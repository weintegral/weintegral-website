<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Thrown by App\Services\AccessControl when an operation breaks a rule
 * (an invalid lifecycle transition, an invariant). Renders as a redirect
 * back with the message as an error, so controllers needn't catch it.
 */
class AccessChangeRefused extends DomainException
{
    public function render(): RedirectResponse
    {
        return back()->withErrors(['access' => $this->getMessage()]);
    }
}
