<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A team's public page: name, sport, captain and roster through TeamResource. Pending
 * invitations and captain transfers are never loaded here, so they cannot show.
 */
class TeamController extends Controller
{
    public function show(Request $request, Team $team): View
    {
        $team->load(['sport', 'captain', 'activeMemberships.user'])->loadCount('activeMemberships');

        return view('site.teams.show', ['team' => TeamResource::make($team)->toResponse($request)->getData(true)['data']]);
    }
}
