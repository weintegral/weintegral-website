<?php

namespace App\Http\Middleware;

use App\Services\AccessControl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users who must use two-factor authentication (see
 * AccessControl::requiresTwoFactor) are sent to the profile page to set it
 * up before they get any further. The page they wanted is remembered so the
 * profile page can link back to it once 2FA is on.
 */
class EnsureTwoFactorIsEnabled
{
    public const INTENDED_URL = 'two_factor.intended';

    public function __construct(private AccessControl $accessControl) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $this->accessControl->requiresTwoFactor($user) && ! $user->hasEnabledTwoFactorAuthentication()) {
            if ($request->expectsJson()) {
                abort(403, 'Two-factor authentication is required.');
            }

            if ($request->isMethod('GET')) {
                $request->session()->put(self::INTENDED_URL, $request->fullUrl());
            }

            return redirect()->route('profile')
                ->with('status', 'Turn on two-factor authentication to continue.');
        }

        $request->session()->forget(self::INTENDED_URL);

        return $next($request);
    }
}
