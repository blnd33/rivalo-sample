<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Profile tab. Signed out: what an account unlocks. Signed in: the player's account summary
 * (profile editing, settings, teams and the rest arrive in Phase 4).
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        if (! $user) {
            return view('site.me.guest');
        }

        return view('site.me.show', [
            'user' => $user,
            'disciplines' => $user->disciplines()->active()->with('sport')->orderBy('name')->get(),
        ]);
    }
}
