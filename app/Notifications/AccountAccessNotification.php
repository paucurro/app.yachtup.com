<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an admin creates an account (or resends access): the user picks their own password.
 * Rendered in the user's interface language (User implements HasLocalePreference).
 */
class AccountAccessNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('Your access to :app', ['app' => config('app.name')]))
            ->greeting(__('Hello, :name', ['name' => $notifiable->name]))
            ->line(__('An account has been created for you in :app.', ['app' => config('app.name')]))
            ->action(__('Choose my password'), $url)
            ->line(__('This link expires in :count minutes. If it has expired, ask the office to send you a new one.', ['count' => $minutes]));
    }
}
