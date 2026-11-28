<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends any session signed in before the User's sessions were revoked
 * (AccessControl bumps users.session_version on deactivation). The version
 * a session signed in under is kept in the session itself, so this works
 * with any session driver. Runs on every web request; the route's own
 * `auth` middleware then refuses the now signed-out visitor.
 */
class EndRevokedSessions
{
    public const SESSION_KEY = 'auth.session_version';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User && $request->session()->get(self::SESSION_KEY, 0) < $user->session_version) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
