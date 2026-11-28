<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the User: a Platform Admin approved their Signup.
 */
class SignupApproved extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your WeIntegral account is approved')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A Platform Admin approved your Signup. You can now sign in.')
            ->action('Sign in', route('login'));
    }
}
