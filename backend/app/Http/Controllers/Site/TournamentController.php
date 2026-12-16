<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentEntryResource;
use App\Http\Resources\TournamentResource;
use App\Models\Sport;
use App\Models\Tournament;
use App\Queries\TournamentFixtures;
use App\Queries\TournamentListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public tournament pages: the list (with sport and list filters), a tournament's page and its
 * fixtures. Every field shown comes from TournamentResource (the app's whitelist) or
 * TournamentFixtures, so the website can never show more than the app.
 */
class TournamentController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly TournamentFixtures $fixtures) {}

    public function index(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(TournamentListing::SCOPES)],
            'sport' => ['nullable', 'string', 'max:64'],
            'open' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $scope = $data['scope'] ?? 'upcoming';

        // "Mine" and "For you" need an account; come back here after signing in.
        if (! $user && in_array($scope, ['mine', 'for_me'], true)) {
            return redirect()->guest(route('login'));
        }

        $sports = Sport::query()
            ->active()
            ->whereHas('disciplines', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'name_translations', 'icon']);
        $sport = isset($data['sport']) ? $sports->firstWhere('slug', $data['sport']) : null;
        $openOnly = ($data['open'] ?? false) && in_array($scope, ['upcoming', 'for_me'], true);

        $page = TournamentListing::query([
            'scope' => $scope,
            'sport_id' => $sport?->id,
            'status' => $openOnly ? TournamentStatus::RegistrationOpen->value : null,
        ], $user)->paginate(self::PER_PAGE)->withQueryString();

        return view('site.tournaments.index', [
            'tournaments' => TournamentResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'scope' => $scope,
            'scopes' => $user ? TournamentListing::SCOPES : ['upcoming', 'past'],
            'sports' => $sports,
            'sport' => $sport,
            'openOnly' => $openOnly,
            'hasSports' => $user && $user->disciplines()->exists(),
        ]);
    }

    public function show(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);

        $t = TournamentResource::make($tournament->load(['sport', 'discipline', 'season']))->detailed()->resolve($request);
        $myEntry = $this->myEntry($request, $tournament);

        // Players may cancel their own entry (or their team's, as captain) while registration is open.
        $canCancel = $myEntry !== null && $tournament->isRegistrationWindowOpen()
            && $request->user()->can('cancel', $tournament->entries()->with('team')->find($myEntry['id']));

        return view('site.tournaments.show', [
            't' => $t,
            'entrants' => $this->fixtures->entrants($tournament),
            'myEntry' => $myEntry,
            'canCancel' => $canCancel,
            'hasFixtures' => $this->hasPublishedFixtures($tournament),
        ]);
    }

    public function fixtures(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);

        return view('site.tournaments.fixtures', [
            't' => TournamentResource::make($tournament->load(['sport', 'discipline']))->resolve($request),
            'fixtures' => $this->fixtures->forTournament($tournament, $request->user()),
        ]);
    }

    /** The signed-in player's active entry in this tournament, as the app shows it. */
    private function myEntry(Request $request, Tournament $tournament): ?array
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $entry = $tournament->entries()
            ->where(fn ($q) => $q->where('registered_by_id', $user->id)
                ->orWhereHas('activeMembers', fn ($m) => $m->where('user_id', $user->id)))
            ->whereIn('registration_status', RegistrationStatus::activeValues())
            ->with(['team', 'activeMembers'])
            ->latest()
            ->first();

        return $entry ? TournamentEntryResource::make($entry)->resolve($request) : null;
    }

    private function hasPublishedFixtures(Tournament $tournament): bool
    {
        return $tournament->stages()
            ->whereIn('status', [StageStatus::Published->value, StageStatus::Completed->value])
            ->exists();
    }
}
