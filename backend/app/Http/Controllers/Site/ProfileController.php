<?php

namespace App\Http\Controllers\Site;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicProfileResource;
use App\Models\User;
use App\Services\FollowService;
use App\Services\MatchHistoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A player's public profile (/u/{username}) through PublicProfileResource, which applies the
 * player's privacy settings, and head-to-head pages. Suspended, banned and deleted accounts answer 404, as in the app.
 */
class ProfileController extends Controller
{
    public function show(Request $request, string $username, FollowService $follows): View
    {
        $user = $this->player($username);

        return view('site.profile', [
            'p' => PublicProfileResource::make($user)->toResponse($request)->getData(true)['data'],
            'follow' => ['following' => $follows->isFollowing($request->user(), $user), 'count' => $follows->followerCount($user)],
        ]);
    }

    /**
     * Stats (/u/{username}/stats): win rate per sport, winning streaks, best finish and biggest
     * win, from approved results only. Hidden when the player hides their tournament history.
     */
    public function stats(Request $request, string $username, MatchHistoryService $history): View
    {
        $user = $this->player($username);

        return view('site.stats', [
            'p' => PublicProfileResource::make($user)->toResponse($request)->getData(true)['data'],
            'stats' => $user->privacySetting('show_tournament_history') ? $history->stats($user) : null,
        ]);
    }

    /**
     * Head-to-head (/u/{a}/vs/{b}): every approved match between the two, with the record from
     * the first player's side. Shown only when both players show their tournament history.
     */
    public function headToHead(Request $request, string $a, string $b, MatchHistoryService $history): View
    {
        $first = $this->player($a);
        $second = $this->player($b);
        abort_if($first->is($second), 404);

        $visible = $first->privacySetting('show_tournament_history') && $second->privacySetting('show_tournament_history');

        return view('site.head-to-head', [
            'a' => PublicProfileResource::make($first)->toResponse($request)->getData(true)['data'],
            'b' => PublicProfileResource::make($second)->toResponse($request)->getData(true)['data'],
            'h2h' => $visible ? $history->headToHead($first, $second) : null,
        ]);
    }

    private function player(string $username): User
    {
        return User::where('username', mb_strtolower($username))
            ->whereIn('status', [UserStatus::Active->value, UserStatus::PendingDeletion->value])
            ->firstOrFail();
    }
}
