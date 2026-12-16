<?php

namespace App\Http\Middleware;

use App\Services\SignInService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Player website requests use the "player" session guard, so `$request->user()`, policies and
 * the API Resources all see the signed-in player. A suspended or deleted account is signed out at
 * its next page view (the website equivalent of EnsureAccountActive).
 */
class PlayerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('player');

        $user = Auth::guard('player')->user();
        if ($user && ! SignInService::canSignIn($user)) {
            Auth::guard('player')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => __('This account is not available. Contact support if you think this is a mistake.'),
            ]);
        }

        return $next($request);
    }
}
