<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentResource;
use App\Models\TournamentMatch;
use App\Queries\TournamentFixtures;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A match page: sides, score, status, time and place. The data is the app's own match JSON
 * (TournamentFixtures::match), which answers null for draft tournaments or unpublished stages.
 */
class MatchController extends Controller
{
    public function __construct(private readonly TournamentFixtures $fixtures) {}

    public function show(Request $request, TournamentMatch $match): View
    {
        $m = $this->fixtures->match($match, $request->user());
        abort_if($m === null, 404);

        return view('site.matches.show', [
            'm' => $m,
            't' => TournamentResource::make($match->tournament->load(['sport', 'discipline']))->resolve($request),
        ]);
    }
}
