<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdminCommand extends Command
{
    protected $signature = 'security:admin
        {email : Email address of the verified user account}
        {--revoke : Revoke administrator privileges instead of granting them}';

    protected $description = 'Grant or revoke platform administrator access for a verified account.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user instanceof User || $user->isSandbox() || ! $user->hasRealVerifiedEmail()) {
            $this->error("No verified non-sandbox account found for '{$email}'.");

            return self::FAILURE;
        }

        $grant = ! (bool) $this->option('revoke');
        $user->forceFill(['is_admin' => $grant])->save();

        $action = $grant ? 'Granted' : 'Revoked';
        $this->info("{$action} administrator access for {$user->email} (User #{$user->id}).");

        return self::SUCCESS;
    }
}
