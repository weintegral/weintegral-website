<?php

namespace App\Listeners;

use App\Http\Middleware\EndRevokedSessions;
use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Records, in the new session, which session version the User signed in
 * under, so EndRevokedSessions can end it once that version is superseded.
 */
class StampSessionVersion
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User && app()->bound('session.store')) {
            session()->put(EndRevokedSessions::SESSION_KEY, $event->user->session_version);
        }
    }
}
