<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security alert dispatched to the previous email address whenever an account's
 * primary email is updated so unauthorized changes are detected immediately.
 */
class SecurityEmailChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $newEmail,
        private readonly string $requestIp
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = (string) config('branding.name', 'SubShield');

        return (new MailMessage)
            ->subject("Security alert: Your {$appName} email address was changed")
            ->line("The email address on your {$appName} account was updated to {$this->newEmail}.")
            ->line("Request IP: {$this->requestIp}. All other active sessions have been signed out automatically.")
            ->line('If you did not authorize this change, please contact support immediately and secure your credentials.');
    }
}
