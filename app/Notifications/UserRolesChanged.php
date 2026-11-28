<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the User: a Platform Admin changed which Roles they hold.
 */
class UserRolesChanged extends Notification
{
    /**
     * @param  array<string>  $roles  the names of the Roles the User now holds
     */
    public function __construct(public array $roles)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your WeIntegral Roles have changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A Platform Admin changed the Roles on your account.')
            ->line($this->roles
                ? 'You now hold: '.implode(', ', $this->roles).'.'
                : 'You no longer hold any Roles.')
            ->action('Go to your dashboard', route('dashboard'));
    }
}
