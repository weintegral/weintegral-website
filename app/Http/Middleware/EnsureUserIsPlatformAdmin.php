<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin dashboard is for Platform Admins only; everyone else gets a 403.
 * Sits inside the `approved` group, so the User is already Approved here.
 */
class EnsureUserIsPlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_platform_admin, 403);

        return $next($request);
    }
}
