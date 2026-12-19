<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Out-of-band notice sent when someone attempts to register with an already-existing
 * non-admin account email so public registration never leaks account existence on screen.
 */
class ExistingAccountRegistrationAttemptNotification extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sign-in help for your '.config('branding.name', 'SubShield').' account')
            ->line('Someone tried to create a new account using this email address.')
            ->line('You already have an account with us. You can sign in directly or request a password reset if you forgot your password.')
            ->action('Sign In', route('login'))
            ->line('If you did not initiate this request, you can safely ignore this message.');
    }
}
