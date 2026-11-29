<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Auth\Events\Verified;

class MarkSignupPending
{
    public function __construct(private AccessControl $access)
    {
    }

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->access->signupVerified($event->user);
        }
    }
}
