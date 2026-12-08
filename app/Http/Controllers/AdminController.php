<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AiExtractionAudit;
use App\Models\SecurityBan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\FxRateService;
use App\Services\SecurityBanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(FxRateService $fx): View
    {
        $metrics = [
            'total_users' => User::count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'ai_scans_30d' => AiExtractionAudit::where('created_at', '>=', now()->subDays(30))->count(),
            'active_bans' => SecurityBan::where(function ($query): void {
                $query->where('is_permanent', true)
                    ->orWhere('banned_until', '>', now());
            })->count(),
            'fx_updated_at' => $fx->lastUpdated(),
        ];

        $bans = SecurityBan::orderByDesc('updated_at')->limit(100)->get();

        return view('admin.index', compact('metrics', 'bans'));
    }

    public function storeBan(Request $request, SecurityBanService $bans): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:ip,device,user'],
            'value' => ['required', 'string', 'max:180'],
            'reason' => ['required', 'string', 'max:255'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
        ]);

        $type = (string) $validated['type'];
        $value = trim((string) $validated['value']);
        $reason = trim((string) $validated['reason']);
        $durationSeconds = isset($validated['hours']) ? (int) $validated['hours'] * 3600 : null;

        if ($this->targetsCurrentAdmin($request, $type, $value)) {
            return back()->with('error', 'You cannot ban your own active administrator account or IP.');
        }

        $created = $this->applyBan($bans, $type, $value, $reason, $durationSeconds);

        return $created !== null
            ? back()->with('success', "Banned {$created->type} ({$created->identifier_label}) successfully.")
            : back()->with('error', 'Target could not be banned. Verify the user email/ID or identifier.');
    }

    public function destroyBan(SecurityBan $securityBan, SecurityBanService $bans): RedirectResponse
    {
        $label = $securityBan->identifier_label ?? $securityBan->type;
        $bans->unbanById((int) $securityBan->id);

        return back()->with('success', "Removed security ban for {$label} and cleared cache.");
    }

    public function refreshFx(FxRateService $fx): RedirectResponse
    {
        $fx->refresh();

        return back()->with('success', 'Foreign exchange rates refreshed from live provider.');
    }

    public function runBackup(): RedirectResponse
    {
        Artisan::call('app:backup', ['--encrypt' => true]);

        return back()->with('success', 'Encrypted backup snapshot created and old snapshots rotated.');
    }

    private function targetsCurrentAdmin(Request $request, string $type, string $value): bool
    {
        $admin = $request->user();
        if (! $admin instanceof User) {
            return false;
        }

        return match ($type) {
            SecurityBan::TYPE_IP => strtolower($value) === strtolower((string) $request->ip()),
            SecurityBan::TYPE_USER => strtolower($value) === strtolower((string) $admin->email)
                || (ctype_digit($value) && (int) $value === (int) $admin->id),
            default => false,
        };
    }

    private function applyBan(
        SecurityBanService $bans,
        string $type,
        string $value,
        string $reason,
        ?int $durationSeconds
    ): ?SecurityBan {
        return match ($type) {
            SecurityBan::TYPE_IP => $bans->banIp($value, $reason, null, $durationSeconds),
            SecurityBan::TYPE_DEVICE => $bans->banDevice($value, $reason, null, null, $durationSeconds),
            SecurityBan::TYPE_USER => $this->banUserByValue($bans, $value, $reason, $durationSeconds),
            default => null,
        };
    }

    private function banUserByValue(
        SecurityBanService $bans,
        string $value,
        string $reason,
        ?int $durationSeconds
    ): ?SecurityBan {
        $target = ctype_digit($value)
            ? User::find((int) $value)
            : User::where('email', strtolower($value))->first();

        return $target instanceof User ? $bans->banUser($target, $reason, null, $durationSeconds) : null;
    }
}
