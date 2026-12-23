<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentResource;
use App\Models\Venue;
use App\Queries\TournamentListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Venue pages: photos, map link, opening hours, and the tournaments played there. */
class VenueController extends Controller
{
    public function index(Request $request): View
    {
        $venues = Venue::where('is_active', true)
            ->withCount(['tournaments as upcoming_count' => fn ($q) => $q->whereNotIn('status', ['draft', 'completed', 'cancelled'])])
            ->orderBy('city')->orderBy('name')->get();

        return view('site.venues.index', ['venues' => $venues]);
    }

    public function show(Request $request, Venue $venue): View
    {
        abort_unless($venue->is_active, 404);

        return view('site.venues.show', [
            'venue' => $venue,
            'upcoming' => TournamentResource::collection(
                TournamentListing::query(['scope' => 'upcoming', 'venue_id' => $venue->id])->limit(12)->get()
            )->resolve($request),
            'past' => TournamentResource::collection(
                TournamentListing::query(['scope' => 'past', 'venue_id' => $venue->id])->limit(6)->get()
            )->resolve($request),
        ]);
    }
}
