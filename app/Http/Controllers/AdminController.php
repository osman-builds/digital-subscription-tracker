<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AiExtractionAudit;
use App\Models\SecurityBan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Ai\ResilientAiProvider;
use App\Services\FxRateService;
use App\Services\SecurityBanService;
use App\Support\SessionRevoker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class AdminController extends Controller
{
    private const TAB_SYSTEM_CONTROLS = '#system-controls';

    private const TAB_SECURITY_BANS = '#security-bans';

    private const TAB_USERS_DIRECTORY = '#users-directory';

    public function index(Request $request, FxRateService $fx, SecurityBanService $banService): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $backups = $this->recentBackups();
        $rates = $fx->getRates();

        $metrics = [
            'total_users' => User::count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'ai_scans_30d' => AiExtractionAudit::where('created_at', '>=', now()->subDays(30))->count(),
            'active_bans' => SecurityBan::where(function ($query): void {
                $query->where('is_permanent', true)
                    ->orWhere('banned_until', '>', now());
            })->count(),
            'permanent_bans' => SecurityBan::where('is_permanent', true)->count(),
            'backup_count' => count($backups),
            'fx_updated_at' => $fx->lastUpdated(),
            'fx_is_fallback' => $fx->isFallback(),
        ];

        $fxPreview = [
            'USD' => (float) ($rates['USD'] ?? 0),
            'EUR' => (float) ($rates['EUR'] ?? 0),
            'GBP' => (float) ($rates['GBP'] ?? 0),
            'SGD' => (float) ($rates['SGD'] ?? 0),
        ];

        $systemHealth = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => (string) config('app.env'),
            'sandbox_ttl_minutes' => (int) config('demo.sandbox_ttl_minutes', 10),
            'turnstile_enabled' => (string) config('services.turnstile.site_key', '') !== ''
                && (string) config('services.turnstile.secret_key', '') !== '',
            'cloudflare_ai_configured' => ResilientAiProvider::isCloudflareConfigured(),
            'groq_configured' => (string) config('services.groq.key', '') !== '',
            'gd_available' => function_exists('imagecreatefromstring'),
            'session_driver' => (string) config('session.driver'),
            'stealth_path_active' => (string) config('admin.path', '') !== '',
        ];

        $usersQuery = User::withCount('subscriptions')->latest('id');
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $usersQuery->where(function ($query) use ($escaped): void {
                $query->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        $users = $usersQuery->limit(50)->get()->map(static function (User $user) use ($banService): array {
            return [
                'model' => $user,
                'is_banned' => $banService->isUserBanned($user),
            ];
        });

        $bans = SecurityBan::orderByDesc('is_permanent')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        return view('admin.index', compact('metrics', 'fxPreview', 'backups', 'systemHealth', 'users', 'bans', 'search'));
    }

    public function storeBan(Request $request, SecurityBanService $bans): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:ip,device,user'],
            'value' => ['required', 'string', 'max:180'],
            'reason' => ['required', 'string', 'max:255'],
            'policy' => ['nullable', 'in:permanent,temporary'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:87600'],
            'return_tab' => ['nullable', 'in:security-bans,users-directory'],
        ]);

        $type = (string) $validated['type'];
        $value = trim((string) $validated['value']);
        $reason = trim((string) $validated['reason']);
        $policy = (string) ($validated['policy'] ?? 'permanent');
        $durationSeconds = ($policy === 'temporary' && isset($validated['hours']))
            ? (int) $validated['hours'] * 3600
            : null;
        $targetTab = ($validated['return_tab'] ?? '') === 'users-directory'
            ? self::TAB_USERS_DIRECTORY
            : self::TAB_SECURITY_BANS;

        if ($this->targetsCurrentAdmin($request, $type, $value)) {
            return $this->redirectToTab($targetTab)
                ->with('error', 'You cannot ban your own active administrator account or IP.');
        }

        $created = $this->applyBan($bans, $type, $value, $reason, $durationSeconds);
        $scopeLabel = $durationSeconds === null ? 'permanently (unlimited)' : 'temporarily';

        return $created !== null
            ? $this->redirectToTab($targetTab)->with('success', "Banned {$created->type} ({$created->identifier_label}) {$scopeLabel}.")
            : $this->redirectToTab($targetTab)->with('error', 'Target could not be banned. Verify the user email/ID or ensure it is not a protected admin.');
    }

    public function makeBanPermanent(SecurityBan $securityBan, SecurityBanService $bans): RedirectResponse
    {
        $label = $securityBan->identifier_label ?? $securityBan->type;
        $bans->upgradeToPermanent($securityBan);

        return $this->redirectToTab(self::TAB_SECURITY_BANS)
            ->with('success', "Upgraded {$label} to an unlimited permanent ban.");
    }

    public function destroyBan(SecurityBan $securityBan, SecurityBanService $bans): RedirectResponse
    {
        $label = $securityBan->identifier_label ?? $securityBan->type;
        $bans->unbanById((int) $securityBan->id);

        return $this->redirectToTab(self::TAB_SECURITY_BANS)
            ->with('success', "Removed security ban for {$label} and restored access.");
    }

    public function revokeUserSessions(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()?->id) {
            return $this->redirectToTab(self::TAB_USERS_DIRECTORY)
                ->with('error', 'Cannot force-revoke your own active admin session from here.');
        }

        SessionRevoker::revokeAllSessions($user);

        return $this->redirectToTab(self::TAB_USERS_DIRECTORY)
            ->with('success', "Revoked all active sessions for {$user->email}.");
    }

    public function unbanUser(User $user, SecurityBanService $bans): RedirectResponse
    {
        $removed = $bans->unban(SecurityBan::TYPE_USER, (string) $user->id);

        return $removed
            ? $this->redirectToTab(self::TAB_USERS_DIRECTORY)->with('success', "Unbanned account {$user->email} and cleared ban cache.")
            : $this->redirectToTab(self::TAB_USERS_DIRECTORY)->with('error', "No active account ban was found for {$user->email}.");
    }

    public function refreshFx(FxRateService $fx): RedirectResponse
    {
        $fx->refresh();
        $message = $fx->isFallback()
            ? 'Live FX provider is currently unreachable; refreshed with offline baseline rates.'
            : 'Foreign exchange rates synced successfully from live provider.';

        return $this->redirectToTab(self::TAB_SYSTEM_CONTROLS)->with('success', $message);
    }

    public function runBackup(): RedirectResponse
    {
        Artisan::call('app:backup', ['--encrypt' => true]);

        return $this->redirectToTab(self::TAB_SYSTEM_CONTROLS)
            ->with('success', 'Encrypted backup snapshot created and old snapshots rotated.');
    }

    public function runReminders(): RedirectResponse
    {
        Artisan::call('subscriptions:remind', ['--days' => 7]);
        Artisan::call('subscriptions:remind', ['--days' => 3]);

        return $this->redirectToTab(self::TAB_SYSTEM_CONTROLS)
            ->with('success', 'Executed both 7-day and 3-day renewal reminder sweeps.');
    }

    public function clearCache(): RedirectResponse
    {
        Cache::forget('fx_rates_myr');
        Cache::forget('fx_rates_myr_updated_at');
        Cache::forget('fx_rates_myr_is_fallback');
        Artisan::call('view:clear');

        return $this->redirectToTab(self::TAB_SYSTEM_CONTROLS)
            ->with('success', 'Cleared FX & compiled view caches safely (security bans, offense counters, and user OTPs preserved).');
    }

    private function redirectToTab(string $anchor): RedirectResponse
    {
        return redirect()->to(route('admin.index').$anchor);
    }

    /**
     * @return list<array{name: string, size_kb: string, created_at: string, encrypted: bool}>
     */
    private function recentBackups(): array
    {
        $backupDir = storage_path('app/backups');
        if (! File::isDirectory($backupDir)) {
            return [];
        }

        $files = File::glob("{$backupDir}/subshield-backup-*.json*") ?: [];
        usort($files, static fn (string $a, string $b): int => (int) filemtime($b) <=> (int) filemtime($a));

        return array_map(static function (string $filePath): array {
            $sizeBytes = (int) (filesize($filePath) ?: 0);

            return [
                'name' => basename($filePath),
                'size_kb' => number_format($sizeBytes / 1024, 2),
                'created_at' => date('M d, Y H:i', (int) filemtime($filePath)),
                'encrypted' => str_ends_with($filePath, '.enc'),
            ];
        }, array_slice($files, 0, 8));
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

        return ($target instanceof User && ! $target->isAdmin())
            ? $bans->banUser($target, $reason, null, $durationSeconds)
            : null;
    }
}
