<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SecurityBan;
use App\Models\User;
use App\Services\SecurityBanService;
use Illuminate\Console\Command;

class ManageSecurityBansCommand extends Command
{
    protected $signature = 'security:bans
        {action=list : Action to perform: list, ban, or unban}
        {--type= : Target type for ban/unban: ip, device, or user}
        {--value= : Target IP address, device ID, user ID, or user email}
        {--id= : Ban record ID to remove when using unban}
        {--reason=Manual security ban : Reason stored on the ban record}
        {--hours= : Optional temporary ban duration in hours (omit for permanent)}';

    protected $description = 'Inspect, create, or lift persistent IP, device, and user security bans.';

    public function handle(SecurityBanService $bans): int
    {
        $action = strtolower((string) $this->argument('action'));

        return match ($action) {
            'list' => $this->listBans(),
            'ban' => $this->createBan($bans),
            'unban' => $this->removeBan($bans),
            default => $this->failWithMessage("Unsupported action '{$action}'. Use list, ban, or unban."),
        };
    }

    private function listBans(): int
    {
        $rows = SecurityBan::orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(static fn (SecurityBan $ban): array => [
                $ban->id,
                $ban->type,
                $ban->identifier_label ?? substr($ban->identifier_hash, 0, 12),
                $ban->is_permanent ? 'PERMANENT' : ($ban->banned_until?->toDateTimeString() ?? 'expired'),
                $ban->offense_count,
                $ban->reason,
            ])
            ->all();

        if ($rows === []) {
            $this->info('No security bans currently recorded.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Type', 'Identifier', 'Expires', 'Offenses', 'Reason'], $rows);

        return self::SUCCESS;
    }

    private function createBan(SecurityBanService $bans): int
    {
        $type = strtolower(trim((string) $this->option('type')));
        $value = trim((string) $this->option('value'));
        $reason = trim((string) $this->option('reason')) ?: 'Manual security ban';
        $hours = $this->option('hours');
        $durationSeconds = is_numeric($hours) && (int) $hours > 0 ? (int) $hours * 3600 : null;

        if ($value === '') {
            return $this->failWithMessage('Please provide --value for the target IP, device ID, or user.');
        }

        $ban = match ($type) {
            SecurityBan::TYPE_IP => $bans->banIp($value, $reason, null, $durationSeconds),
            SecurityBan::TYPE_DEVICE => $bans->banDevice($value, $reason, null, null, $durationSeconds),
            SecurityBan::TYPE_USER => $this->banResolvedUser($bans, $value, $reason, $durationSeconds),
            default => null,
        };

        if ($ban === null) {
            return $this->failWithMessage("Unable to create ban for type '{$type}' and value '{$value}'.");
        }

        $scope = $ban->is_permanent ? 'permanently' : 'until '.$ban->banned_until?->toDateTimeString();
        $this->info("Banned {$ban->type} ({$ban->identifier_label}) {$scope} [ID #{$ban->id}].");

        return self::SUCCESS;
    }

    private function banResolvedUser(
        SecurityBanService $bans,
        string $value,
        string $reason,
        ?int $durationSeconds
    ): ?SecurityBan {
        $user = ctype_digit($value)
            ? User::find((int) $value)
            : User::where('email', strtolower($value))->first();

        return $user instanceof User ? $bans->banUser($user, $reason, null, $durationSeconds) : null;
    }

    private function removeBan(SecurityBanService $bans): int
    {
        $id = $this->option('id');
        if (is_numeric($id) && (int) $id > 0) {
            $removed = $bans->unbanById((int) $id);
        } else {
            $type = strtolower(trim((string) $this->option('type')));
            $value = trim((string) $this->option('value'));
            $removed = ($type !== '' && $value !== '') && $bans->unban($type, $value);
        }

        if (! $removed) {
            return $this->failWithMessage('No matching security ban was found.');
        }

        $this->info('Security ban removed and cache cleared.');

        return self::SUCCESS;
    }

    private function failWithMessage(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
