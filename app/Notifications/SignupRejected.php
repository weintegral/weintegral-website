<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the User: a Platform Admin did not approve their Signup.
 */
class SignupRejected extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your WeIntegral Signup was not approved')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A Platform Admin reviewed your Signup and did not approve it.')
            ->line('If you think this is a mistake, reply to this email or contact WeIntegral.');
    }
}
