<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Enums\RegistrationType;
use App\Enums\TeamStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentResource;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tournament registration on the website, the same flow as the app: individuals confirm in one
 * step; pairs and teams register through a team the player captains, choosing starters and
 * substitutes from its accepted members. Every rule (open window, capacity and waitlist, email
 * verified, paid-entry flag, roster size, conflicts) is enforced by RegistrationService.
 */
class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function create(Request $request, Tournament $tournament): View|RedirectResponse
    {
        abort_unless($tournament->status->isPublic(), 404);
        $user = $request->user();

        if ($this->activeEntry($tournament, $user)) {
            return redirect()->route('tournaments.show', $tournament);
        }
        if (! $tournament->isRegistrationWindowOpen()) {
            return redirect()->route('tournaments.show', $tournament)
                ->withErrors(['registration' => __('Registration is not open for this tournament.')]);
        }

        $teams = $tournament->registration_type === RegistrationType::Individual
            ? new Collection
            : $this->eligibleTeams($tournament, $user);
        $team = $teams->firstWhere('slug', $request->query('team')) ?? ($teams->count() === 1 ? $teams->first() : null);

        return view('site.tournaments.register', [
            't' => TournamentResource::make($tournament->load(['sport', 'discipline']))->detailed()->resolve($request),
            'tournament' => $tournament,
            'teams' => $teams,
            'team' => $team,
            'members' => $team ? $team->activeMemberships->sortByDesc(fn ($m) => $m->user_id === $team->captain_id)->values() : collect(),
        ]);
    }

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        abort_unless($tournament->status->isPublic(), 404);
        $data = $request->validate([
            'team' => ['nullable', 'string', 'max:160'],
            'roster' => ['nullable', 'array', 'max:60'],
            'roster.*' => ['in:player,substitute,none'],
        ]);
        $user = $request->user();

        $team = null;
        if ($tournament->registration_type !== RegistrationType::Individual && ! empty($data['team'])) {
            $team = Team::where('slug', $data['team'])->first();
        }

        // roster[user_id] = player | substitute | none
        $roster = collect($data['roster'] ?? [])->filter(fn ($v, $k) => ctype_digit((string) $k));
        $players = $roster->filter(fn ($role) => $role === 'player')->keys()->map(fn ($id) => (int) $id)->values()->all();
        $substitutes = $roster->filter(fn ($role) => $role === 'substitute')->keys()->map(fn ($id) => (int) $id)->values()->all();

        try {
            $entry = $this->registrations->register($tournament, $user, $team, $players, $substitutes);
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['registration' => $e->getMessage()]);
        }

        return redirect()->route('tournaments.show', $tournament)->with('status',
            $entry->registration_status === RegistrationStatus::Reserved
                ? __("You're in. Your place is reserved.")
                : __("The tournament is full. You're on the waitlist."));
    }

    public function cancel(Request $request, TournamentEntry $entry): RedirectResponse
    {
        $entry->loadMissing(['tournament', 'team']);
        $this->authorize('cancel', $entry);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $tournament = $entry->tournament;

        try {
            $this->registrations->cancel($entry, $request->user(), $data['reason'] ?? null);
        } catch (DomainRuleException $e) {
            return redirect()->route('tournaments.show', $tournament)->withErrors(['registration' => $e->getMessage()]);
        }

        return redirect()->route('tournaments.show', $tournament)->with('status', __('Registration cancelled.'));
    }

    /** Active teams in the tournament's sport that the player captains, with accepted members. */
    private function eligibleTeams(Tournament $tournament, User $user): Collection
    {
        return Team::query()
            ->where('captain_id', $user->id)
            ->where('sport_id', $tournament->sport_id)
            ->where('status', TeamStatus::Active->value)
            ->with(['activeMemberships.user'])
            ->orderBy('name')
            ->get();
    }

    private function activeEntry(Tournament $tournament, User $user): ?TournamentEntry
    {
        return $tournament->entries()
            ->whereIn('registration_status', RegistrationStatus::activeValues())
            ->where(fn ($q) => $q->where('registered_by_id', $user->id)
                ->orWhereHas('activeMembers', fn ($m) => $m->where('user_id', $user->id)))
            ->first();
    }
}
