<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The gate in front of everything signed-in: only Approved Users pass.
 * Anyone else (Pending, Rejected, Deactivated) is sent to the account status page.
 */
class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isApproved()) {
            return $request->expectsJson()
                ? abort(403, 'Your account is not active.')
                : redirect()->route('account.status');
        }

        return $next($request);
    }
}
