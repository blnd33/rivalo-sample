<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\MatchHistoryService;
use App\Services\PlayerStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Profile tab. Signed out: what an account unlocks. Signed in: the player's account summary
 * (profile editing, settings, teams and the rest arrive in Phase 4).
 */
class AccountController extends Controller
{
    public function show(Request $request, PlayerStatsService $stats, MatchHistoryService $history): View
    {
        $user = $request->user();
        if (! $user) {
            return view('site.me.guest');
        }

        return view('site.me.show', [
            'user' => $user,
            'stats' => $stats->summary($user),
            'recentMatches' => $history->recent($user, 5),
            'scoringCount' => $user->isStaff() ? RefereeController::tournamentsFor($user)->count() : 0,
            'disciplines' => $user->disciplines()->active()->with('sport')->orderBy('name')->get(),
        ]);
    }
}
