<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyReceiptRequest;
use App\Http\Requests\ScanReceiptRequest;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Ai\ResilientAiProvider;
use App\Services\BotDefenseService;
use App\Services\FxRateService;
use App\Services\ReceiptScannerService;
use App\Services\SandboxCategoryStore;
use App\Services\SandboxService;
use App\Services\SandboxSubscriptionStore;
use App\Services\SecurityBanService;
use App\Services\SubscriptionLedgerService;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReceiptScanController extends Controller
{
    private const MAX_GLOBAL_INFLIGHT_SCANS = 4;

    private const GLOBAL_INFLIGHT_CACHE_KEY = 'ai_receipt_scan:global_inflight';

    public function __construct(
        private readonly ReceiptScannerService $scanner,
        private readonly SubscriptionLedgerService $ledger,
        private readonly FxRateService $fx,
        private readonly SandboxCategoryStore $sandboxCategories,
        private readonly SandboxSubscriptionStore $sandboxSubscriptions,
        private readonly SandboxService $sandbox,
    ) {}

    /**
     * Statelessly scan an uploaded receipt image or PDF invoice in RAM without disk persistence.
     */
    public function scan(ScanReceiptRequest $request, BotDefenseService $botDefense): JsonResponse
    {
        $blocked = $botDefense->guardJsonRequest($request);
        if ($blocked !== null) {
            return $blocked;
        }

        $user = $request->user();

        if ($user->isSandbox()) {
            return response()->json(
                $this->scanner->simulateSandboxScan(
                    $user,
                    $this->sandboxCategories->all($user->id),
                    $this->sandboxSubscriptions->active($user->id)
                )
            );
        }

        return $this->executeLiveScan($request, $user);
    }

    private function executeLiveScan(ScanReceiptRequest $request, User $user): JsonResponse
    {
        $uploadedFile = $request->file('receipt');
        $tempPath = $uploadedFile?->getRealPath();

        if (! ResilientAiProvider::hasAnyConfiguredProvider()) {
            $this->cleanupTempPath($tempPath);

            return response()->json([
                'message' => 'AI receipt scanning is not configured on this environment yet.',
            ], 503);
        }

        $userLock = Cache::lock('ai_receipt_scan:user:'.$user->id, 30);
        if (! $userLock->get()) {
            $this->cleanupTempPath($tempPath);

            return response()->json([
                'message' => 'Another receipt scan is already in progress for your account. Please wait a few seconds.',
            ], 429);
        }

        return $this->runWithGlobalScanSlot($request, $user, $uploadedFile, $tempPath, $userLock);
    }

    private function runWithGlobalScanSlot(
        ScanReceiptRequest $request,
        User $user,
        mixed $uploadedFile,
        string|false|null $tempPath,
        Lock $userLock
    ): JsonResponse {
        if (! $this->acquireGlobalScanSlot()) {
            $userLock->release();
            $this->cleanupTempPath($tempPath);

            return response()->json([
                'message' => 'AI receipt scanning is currently at capacity. Please retry in a few seconds.',
            ], 503);
        }

        try {
            $result = $this->scanner->scan($uploadedFile, $user);

            return response()->json($result);
        } catch (ValidationException $e) {
            if (array_key_exists('receipt_security', $e->errors())) {
                app(SecurityBanService::class)->recordMaliciousOffense(
                    $request,
                    'Malicious receipt image or vision prompt-injection attempt',
                    2
                );
            }

            throw $e;
        } catch (Throwable $e) {
            Log::warning('ReceiptScanner failed', [
                'user_id' => $user->id,
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to analyze receipt right now. Please verify the file is legible or fill in details manually.',
            ], 503);
        } finally {
            $this->releaseGlobalScanSlot();
            $userLock->release();
        }
    }

    private function cleanupTempPath(string|false|null $tempPath): void
    {
        if (is_string($tempPath) && $tempPath !== '' && is_file($tempPath)) {
            @unlink($tempPath);
        }
    }

    private function acquireGlobalScanSlot(): bool
    {
        return (bool) Cache::lock('ai_receipt_scan:slot_lock', 3)->block(2, static function (): bool {
            $active = max(0, (int) Cache::get(self::GLOBAL_INFLIGHT_CACHE_KEY, 0));
            if ($active >= self::MAX_GLOBAL_INFLIGHT_SCANS) {
                return false;
            }

            Cache::put(self::GLOBAL_INFLIGHT_CACHE_KEY, $active + 1, 60);

            return true;
        });
    }

    private function releaseGlobalScanSlot(): void
    {
        Cache::lock('ai_receipt_scan:slot_lock', 3)->block(2, static function (): void {
            $active = max(0, (int) Cache::get(self::GLOBAL_INFLIGHT_CACHE_KEY, 0) - 1);
            Cache::put(self::GLOBAL_INFLIGHT_CACHE_KEY, $active, 60);
        });
    }

    /**
     * Apply human-verified receipt details onto an existing subscription and log ledger/price history.
     */
    public function applyToExisting(ApplyReceiptRequest $request, Subscription $subscription): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $currency = strtoupper($validated['currency']);
        $newAmount = (float) $validated['amount'];
        $inputSource = $validated['input_source'] ?? 'ai_pdf';
        $amountMyr = $this->fx->toMyr($newAmount, $currency);

        if ($user->isSandbox()) {
            $this->sandboxSubscriptions->update($user->id, $subscription, [
                'amount' => $newAmount,
                'currency' => $currency,
                'amount_myr' => $amountMyr,
                'billing_cycle' => $validated['billing_cycle'],
                'next_billing_date' => $validated['next_billing_date'],
                'input_source' => $inputSource,
            ]);

            $oldAmount = (float) $subscription->amount;
            if ($oldAmount > 0 && abs($oldAmount - $newAmount) >= 0.01) {
                $this->sandbox->recordPriceHistory(
                    $user->id,
                    (int) $subscription->id,
                    $oldAmount,
                    $newAmount,
                    $currency,
                    SandboxService::SOURCE_AI_SCAN
                );
            }

            $this->sandbox->recordBillingEvent(
                $user->id,
                (int) $subscription->id,
                $newAmount,
                $currency,
                $validated['billing_cycle'],
                SandboxService::SOURCE_AI_SCAN
            );

            return redirect()->route('subscriptions.show', $subscription)
                ->with('success', "Verified receipt applied to \"{$subscription->name}\" (sandbox session only)!");
        }

        $oldAmount = (float) $subscription->amount;
        $oldCurrency = (string) $subscription->currency;

        DB::transaction(function () use ($subscription, $user, $validated, $newAmount, $currency, $amountMyr, $inputSource, $oldAmount, $oldCurrency): void {
            $subscription->update([
                'amount' => $newAmount,
                'currency' => $currency,
                'amount_myr' => $amountMyr,
                'billing_cycle' => $validated['billing_cycle'],
                'next_billing_date' => $validated['next_billing_date'],
                'input_source' => $inputSource,
            ]);

            $this->ledger->recordPriceChangeIfChanged(
                $subscription,
                $oldAmount,
                $oldCurrency,
                $newAmount,
                $currency,
                'ai_receipt'
            );
            $this->ledger->recordEvent($subscription, $user, 'ai_receipt', now()->toDateString());
            $this->ledger->linkAudit(
                $user->id,
                isset($validated['ai_audit_id']) ? (int) $validated['ai_audit_id'] : null,
                $subscription->id,
                'applied_update'
            );
        });

        return redirect()->route('subscriptions.show', $subscription)
            ->with('success', "Verified receipt applied to \"{$subscription->name}\" and logged in billing ledger!");
    }
}
