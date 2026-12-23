<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentEntryResource;
use App\Http\Resources\TournamentResource;
use App\Models\Sport;
use App\Models\Tournament;
use App\Models\User;
use App\Queries\TournamentFixtures;
use App\Queries\TournamentListing;
use App\Services\GalleryService;
use App\Services\MvpService;
use App\Services\PartnerService;
use App\Support\Ics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public tournament pages: the list (with list, sport, city, date and "registration open" filters), a tournament's page and its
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
            'city' => ['nullable', 'string', 'max:80'],
            'when' => ['nullable', Rule::in(TournamentListing::WHEN)],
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
        $cities = TournamentListing::cities();
        $city = isset($data['city']) ? collect($cities)->first(fn ($c) => mb_strtolower($c) === mb_strtolower(trim($data['city']))) : null;
        // Dates only make sense for tournaments still to come.
        $when = in_array($scope, ['upcoming', 'for_me', 'mine'], true) ? ($data['when'] ?? null) : null;

        $page = TournamentListing::query([
            'scope' => $scope,
            'sport_id' => $sport?->id,
            'status' => $openOnly ? TournamentStatus::RegistrationOpen->value : null,
            'city' => $city,
            'when' => $when,
        ], $user)->paginate(self::PER_PAGE)->withQueryString();

        return view('site.tournaments.index', [
            'tournaments' => TournamentResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'scope' => $scope,
            'scopes' => $user ? TournamentListing::SCOPES : ['upcoming', 'past'],
            'sports' => $sports,
            'sport' => $sport,
            'openOnly' => $openOnly,
            'cities' => $cities,
            'city' => $city,
            'when' => $when,
            'hasSports' => $user && $user->disciplines()->exists(),
        ]);
    }

    public function show(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);
        // Close a player-of-the-tournament vote whose time is up (the scheduler does it too).
        app(MvpService::class)->decide($tournament);
        $tournament->refresh();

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
            'mvp' => $this->mvp($request, $tournament),
            'partners' => app(PartnerService::class)->board($tournament, $request->user()),
        ]);
    }

    /** Every photo in the tournament's gallery. */
    public function photos(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);

        return view('site.tournaments.photos', [
            't' => TournamentResource::make($tournament->load(['sport', 'discipline', 'season']))->detailed()->resolve($request),
        ]);
    }

    /** One photo, with previous / next and a share button (its own link for sharing). */
    public function photo(Request $request, Tournament $tournament, int $photo): View
    {
        abort_unless($tournament->status->isPublic(), 404);
        $photos = GalleryService::publicPhotos($tournament);
        $index = collect($photos)->search(fn ($p) => $p['id'] === $photo);
        abort_if($index === false, 404);

        return view('site.tournaments.photo', [
            't' => ['slug' => $tournament->slug, 'name' => $tournament->name],
            'photo' => $photos[$index],
            'index' => $index,
            'count' => count($photos),
            'prev' => $photos[$index - 1]['id'] ?? null,
            'next' => $photos[$index + 1]['id'] ?? null,
        ]);
    }

    /** Vote for the player of the tournament (MvpService rules). */
    public function voteMvp(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $request->validate(['candidate' => ['required', 'integer']]);
        try {
            app(MvpService::class)->vote($tournament, $request->user(), (int) $data['candidate']);
        } catch (DomainRuleException $e) {
            return redirect()->to(route('tournaments.show', $tournament).'#mvp')->withErrors(['mvp' => $e->getMessage()]);
        }

        return redirect()->to(route('tournaments.show', $tournament).'#mvp')->with('status', __('Vote saved. You can change it until voting closes.'));
    }

    /** What the tournament page shows about the player-of-the-tournament vote. */
    private function mvp(Request $request, Tournament $tournament): ?array
    {
        $service = app(MvpService::class);
        $user = $request->user();
        if ($tournament->mvp_decided_at) {
            $winner = $tournament->mvp_user_id ? User::find($tournament->mvp_user_id) : null;

            return ['state' => 'decided', 'winner' => $winner?->isActive() ? [
                'name' => $winner->publicName(), 'username' => $winner->username, 'avatar_url' => $winner->avatarUrl(), 'votes' => (int) $tournament->mvp_votes,
            ] : null];
        }
        if (! $service->isOpen($tournament)) {
            return null;
        }
        $canVote = $user && $service->playerIds($tournament)->contains($user->id);

        return [
            'state' => 'open',
            'closes_at' => $service->closesAt($tournament)->toIso8601String(),
            'can_vote' => $canVote,
            'my_vote' => $canVote ? $service->voteOf($tournament, $user) : null,
            'candidates' => $canVote ? array_values(array_filter($service->candidates($tournament), fn ($c) => $c['user_id'] !== $user->id)) : [],
        ];
    }

    public function fixtures(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);

        return view('site.tournaments.fixtures', [
            't' => TournamentResource::make($tournament->load(['sport', 'discipline', 'season']))->detailed()->resolve($request),
            'fixtures' => $this->fixtures->forTournament($tournament, $request->user()),
        ]);
    }

    /**
     * Venue TV screen: a full-screen page for a TV at the venue with the next matches (time and
     * court), the latest approved results and the table or the current bracket round. Public
     * facts only (the same as the fixtures page); it refreshes itself.
     */
    public function tv(Request $request, Tournament $tournament): View
    {
        abort_unless($tournament->status->isPublic(), 404);

        $fixtures = $this->fixtures->forTournament($tournament, null);
        $matches = collect($fixtures['stages'])->flatMap(fn ($s) => collect($s['rounds'])->flatMap(fn ($r) => $r['matches'])
            ->merge(collect($s['groups'])->flatMap(fn ($g) => collect($g['matches'])->map(fn ($m) => $m + ['group' => $g['name']]))));

        $next = $matches->filter(fn ($m) => in_array($m['status'], ['ready', 'pending'], true)
            && collect($m['slots'])->every(fn ($slot) => $slot['name'] !== null))
            ->sortBy(fn ($m) => [$m['scheduled_at'] === null ? 1 : 0, $m['scheduled_at'] ?? '', $m['round'], $m['position']])
            ->take(8)->values()->all();
        $results = $matches->filter(fn ($m) => $m['status'] === 'completed' && $m['result'])
            ->sortByDesc(fn ($m) => $m['result']['approved_at'] ?? '')
            ->take(6)->values()->all();

        // The stage being played now: the first one not completed, else the last.
        $stage = collect($fixtures['stages'])->first(fn ($s) => $s['status'] !== 'completed') ?? collect($fixtures['stages'])->last();
        $round = null;
        if ($stage && ! $stage['standings'] && ! count($stage['groups'])) {
            $round = collect($stage['rounds'])->first(fn ($r) => collect($r['matches'])->contains(fn ($m) => ! in_array($m['status'], ['completed', 'cancelled', 'bye'], true)))
                ?? collect($stage['rounds'])->last();
        }

        return view('site.tournaments.tv', [
            't' => TournamentResource::make($tournament->load(['sport', 'discipline', 'season']))->detailed()->resolve($request),
            'next' => $next,
            'results' => $results,
            'stage' => $stage,
            'round' => $round,
            'placements' => $fixtures['placements_final'] ? array_slice($fixtures['placements'], 0, 8) : [],
        ]);
    }

    /** "Add to calendar": a calendar file with the tournament's public details. */
    public function calendar(Tournament $tournament): Response
    {
        abort_unless($tournament->status->isPublic() && $tournament->starts_at, 404);

        return response(Ics::tournament($tournament, route('tournaments.show', $tournament->slug)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$tournament->slug.'.ics"',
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
