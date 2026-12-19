<?php

namespace App\Console\Commands;

use App\Models\BillingEvent;
use App\Models\Category;
use App\Models\SecurityBan;
use App\Models\Subscription;
use App\Models\SubscriptionPriceHistory;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

#[Signature('app:backup {--encrypt : Encrypt the JSON snapshot payload at rest using APP_KEY (default in production)} {--plain : Output an unencrypted JSON snapshot} {--keep=14 : Maximum number of recent backup files to retain}')]
#[Description('Create an offline timestamped JSON snapshot of all application data')]
class BackupData extends Command
{
    public const DEFAULT_RETENTION_COUNT = 14;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting SubShield data snapshot...');

        $users = User::all();
        $subscriptions = Subscription::all();
        $categories = Category::all();
        $settings = UserSetting::all();
        $billingEvents = BillingEvent::all();
        $priceHistories = SubscriptionPriceHistory::all();
        $securityBans = SecurityBan::all();

        $backupDir = storage_path('app/backups');
        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0700, true);
        }
        @chmod($backupDir, 0700);

        $encrypt = (bool) $this->option('encrypt')
            || (app()->isProduction() && ! (bool) $this->option('plain'));
        $sealedPublicKey = $this->resolveAsymmetricPublicKey();
        $useSealedBox = $encrypt && $sealedPublicKey !== null;
        $timestamp = now()->format('Y-m-d_H-i-s');
        $extension = $encrypt ? '.json.enc' : '.json';
        $filename = "subshield-backup-{$timestamp}{$extension}";
        $filePath = "{$backupDir}/{$filename}";

        $payload = [
            'meta' => [
                'app' => 'SubShield',
                'timestamp' => now()->toIso8601String(),
                'version' => '1.1',
                'environment' => config('app.env'),
                'encrypted' => $encrypt,
                'encryption_mode' => match (true) {
                    $useSealedBox => 'sodium_sealed_box',
                    $encrypt => 'laravel_app_key',
                    default => 'plain',
                },
                'counts' => [
                    'users' => $users->count(),
                    'subscriptions' => $subscriptions->count(),
                    'categories' => $categories->count(),
                    'settings' => $settings->count(),
                    'billing_events' => $billingEvents->count(),
                    'price_histories' => $priceHistories->count(),
                    'security_bans' => $securityBans->count(),
                ],
            ],
            'data' => [
                'users' => $users,
                'subscriptions' => $subscriptions,
                'categories' => $categories,
                'settings' => $settings,
                'billing_events' => $billingEvents,
                'price_histories' => $priceHistories,
                'security_bans' => $securityBans,
            ],
        ];

        $json = (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $contents = $this->encodeBackupPayload($json, $encrypt, $sealedPublicKey);
        File::put($filePath, $contents);
        @chmod($filePath, 0600);

        $this->table(
            ['Entity', 'Records Dumped'],
            [
                ['Users', $users->count()],
                ['Subscriptions', $subscriptions->count()],
                ['Categories', $categories->count()],
                ['User Settings', $settings->count()],
            ]
        );

        $sizeKb = number_format(filesize($filePath) / 1024, 2);
        $this->info("Snapshot created successfully ({$sizeKb} KB):");
        $this->line("  {$filePath}");

        $pruned = $this->pruneOldBackups($backupDir, max(1, (int) $this->option('keep')));
        if ($pruned > 0) {
            $this->line("  Pruned {$pruned} old backup snapshot(s) to preserve disk space.");
        }

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $backupDir, int $keepCount): int
    {
        $files = File::glob("{$backupDir}/subshield-backup-*.json*") ?: [];
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        $stale = array_slice($files, $keepCount);
        foreach ($stale as $oldFile) {
            File::delete($oldFile);
        }

        return count($stale);
    }

    private function resolveAsymmetricPublicKey(): ?string
    {
        $raw = trim((string) config('services.backup.public_key', ''));
        if ($raw === '' || ! function_exists('sodium_crypto_box_seal')) {
            return null;
        }

        $decoded = base64_decode($raw, true);

        return (is_string($decoded) && strlen($decoded) === SODIUM_CRYPTO_BOX_PUBLICKEYBYTES)
            ? $decoded
            : null;
    }

    private function encodeBackupPayload(string $json, bool $encrypt, ?string $sealedPublicKey): string
    {
        if (! $encrypt) {
            return $json;
        }

        if ($sealedPublicKey !== null && function_exists('sodium_crypto_box_seal')) {
            return 'SEALED1:'.base64_encode(sodium_crypto_box_seal($json, $sealedPublicKey));
        }

        return Crypt::encryptString($json);
    }
}
