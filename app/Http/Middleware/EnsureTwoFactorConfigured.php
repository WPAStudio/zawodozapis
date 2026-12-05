<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && config('zawodozapis.require_two_factor') && ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('profile.show')->with('success', 'Przed korzystaniem z panelu włącz uwierzytelnianie dwuskładnikowe (2FA).');
        }

        return $next($request);
    }
}
