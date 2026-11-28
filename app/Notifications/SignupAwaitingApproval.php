<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To every Platform Admin: a Signup verified its email and waits for review.
 */
class SignupAwaitingApproval extends Notification
{
    public function __construct(public User $signup)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Signup awaiting approval: '.$this->signup->name)
            ->line($this->signup->name.' ('.$this->signup->email.') verified their email and is waiting for a Platform Admin.')
            ->action('Review Signups', route('admin.signups.index'));
    }
}
