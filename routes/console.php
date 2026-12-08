<?php

use App\Jobs\RunEncryptedBackupJob;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Schedule
|--------------------------------------------------------------------------
|
| Register all scheduled tasks here. On Windows/Laragon, trigger the
| scheduler every minute via Task Scheduler:
|   Program: C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe
|   Args:    C:\laragon\www\subscription-tracker\artisan schedule:run
|
*/

// Refresh FX rates every 6 hours (free API tier: 1500 req/month)
Schedule::command('fx:refresh')->everySixHours()->withoutOverlapping();

// Send 7-day advance renewal reminders daily at 08:00 (for users with alert_7_days enabled)
Schedule::command('subscriptions:remind --days=7')->dailyAt('08:00')->withoutOverlapping();

// Send 3-day urgent renewal reminders daily at 08:05 (for users with alert_3_days enabled)
Schedule::command('subscriptions:remind --days=3')->dailyAt('08:05')->withoutOverlapping();

// Dispatch daily encrypted database snapshot at 2am onto the background queue
Schedule::job(new RunEncryptedBackupJob)->dailyAt('02:00');

// Prune 90-day old read/dismissed insights, AI audits, and 30-day expired temporary bans daily at 3am
Schedule::command('model:prune')->dailyAt('03:00')->withoutOverlapping();

// Drain queued background jobs safely via cron when a dedicated Supervisor daemon is not running
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();
