<?php

namespace App\Http\Controllers\Site;

use App\Enums\MatchStatus;
use App\Enums\ResultStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\MatchResult;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Services\ResultService;
use App\Support\SiteFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Courtside scoring: a phone page for tournament staff. Referees (and organizers or global
 * managers) see the matches of the running tournaments they work on, enter a score with big
 * buttons, and approve or reject results players sent. Every change goes through ResultService,
 * with the same rules and audit as the admin panel; the website, app and venue screen show an
 * approved result straight away.
 */
class RefereeController extends Controller
{
    public function __construct(private readonly ResultService $results) {}

    /** Running tournaments this user may score, newest first. */
    public static function tournamentsFor(User $user): Collection
    {
        $running = [TournamentStatus::RegistrationClosed->value, TournamentStatus::InProgress->value];
        $query = Tournament::query()->whereIn('status', $running)->orderBy('starts_at');
        if (! $user->can('tournaments.manage_all')) {
            $query->whereHas('staff', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query->limit(30)->get()
            ->filter(fn (Tournament $t) => self::canScore($user, $t))
            ->values();
    }

    public static function canScore(User $user, Tournament $t): bool
    {
        return $user->can('reviewResults', $t) || $user->can('manageFixtures', $t);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $tournaments = self::tournamentsFor($user);
        $chosen = $tournaments->firstWhere('slug', $request->query('tournament')) ?? $tournaments->first();

        $toScore = $waiting = $done = collect();
        if ($chosen) {
            $matches = TournamentMatch::query()
                ->where('tournament_id', $chosen->id)
                ->whereIn('status', [MatchStatus::Ready->value, MatchStatus::Completed->value])
                ->with(['participants.entry', 'approvedResult', 'results' => fn ($q) => $q->where('status', ResultStatus::Submitted->value)])
                ->get()
                ->each(fn (TournamentMatch $m) => $m->setRelation('tournament', $chosen));
            $row = fn (TournamentMatch $m) => $this->row($m);
            $waiting = $matches->filter(fn ($m) => $m->status === MatchStatus::Ready && $m->results->isNotEmpty())->map($row)->values();
            $toScore = $matches->filter(fn ($m) => $m->status === MatchStatus::Ready && $m->results->isEmpty())
                ->sortBy(fn ($m) => [$m->scheduled_at?->timestamp ?? PHP_INT_MAX, $m->round, $m->position])->map($row)->values();
            $done = $matches->filter(fn ($m) => $m->status === MatchStatus::Completed && $m->approvedResult)
                ->sortByDesc(fn ($m) => $m->approvedResult->reviewed_at?->timestamp ?? 0)->take(10)->map($row)->values();
        }

        return view('site.referee.index', [
            'tournaments' => $tournaments,
            'chosen' => $chosen,
            'toScore' => $toScore,
            'waiting' => $waiting,
            'done' => $done,
            'canApprove' => $chosen && $user->can('reviewResults', $chosen),
            'canMessage' => $chosen && AnnouncementService::canMessage($user, $chosen),
            'updates' => $chosen ? AnnouncementService::eventUpdates($chosen) : [],
        ]);
    }

    public function show(Request $request, TournamentMatch $match): View
    {
        $this->authorizeScoring($request->user(), $match);
        $match->load(['participants.entry', 'tournament.sport', 'approvedResult']);

        return view('site.referee.match', [
            'm' => $match,
            'r' => $this->row($match),
            'pending' => $match->pendingResult(),
            'canApprove' => $request->user()->can('reviewResults', $match->tournament),
            'usesSets' => $match->tournament->sport?->icon === 'padel',
        ]);
    }

    public function score(Request $request, TournamentMatch $match): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeScoring($user, $match);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['normal', 'walkover', 'forfeit', 'no_show', 'disqualification'])],
            'slot1' => ['nullable', 'integer', 'min:0', 'max:999'],
            'slot2' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets' => ['nullable', 'array', 'max:5'],
            'sets.*' => ['array', 'size:2'],
            'sets.*.*' => ['nullable', 'integer', 'min:0', 'max:999'],
            'winner_slot' => ['nullable', Rule::in(['1', '2', 1, 2])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $sets = array_values(array_filter($data['sets'] ?? [], fn ($s) => isset($s[0], $s[1]) && $s[0] !== null && $s[1] !== null));
        $data['sets'] = $data['outcome'] === 'normal' && $sets ? $sets : null;
        $data['winner_slot'] = ($data['winner_slot'] ?? null) !== null ? (int) $data['winner_slot'] : null;
        $data['approve'] = $user->can('reviewResults', $match->tournament);

        try {
            $result = $this->results->submit($match, $user, $data);
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['score' => $e->getMessage()]);
        }

        return $this->backToList($match, $result->status === ResultStatus::Approved
            ? __('Result approved. It is live on the website and the venue screen.')
            : __('Result saved. A referee will approve it.'));
    }

    public function approve(Request $request, MatchResult $result): RedirectResponse
    {
        $match = $result->match;
        $this->authorizeScoring($request->user(), $match);
        try {
            $this->results->approve($result, $request->user());
        } catch (DomainRuleException $e) {
            return back()->withErrors(['score' => $e->getMessage()]);
        }

        return $this->backToList($match, __('Result approved. It is live on the website and the venue screen.'));
    }

    public function reject(Request $request, MatchResult $result): RedirectResponse
    {
        $match = $result->match;
        $this->authorizeScoring($request->user(), $match);
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']]);
        try {
            $this->results->reject($result, $request->user(), trim($data['note']));
        } catch (DomainRuleException $e) {
            return back()->withErrors(['score' => $e->getMessage()]);
        }

        return redirect()->route('referee.match', $match)->with('status', __('Result rejected. The players can send it again.'));
    }

    /** Event-day message to every player in the tournament (AnnouncementService). */
    public function message(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:'.AnnouncementService::EVENT_MESSAGE_MAX],
            'show_on_event' => ['nullable', 'boolean'],
        ]);
        try {
            app(AnnouncementService::class)->sendToTournament($tournament, $request->user(), $data['body'], $request->boolean('show_on_event'));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['message' => $e->getMessage()]);
        }

        return redirect()->route('referee', ['tournament' => $tournament->slug])->with('status', __('Message sent to the players.'));
    }

    private function authorizeScoring(User $user, TournamentMatch $match): void
    {
        abort_unless(self::canScore($user, $match->tournament), 403);
    }

    private function backToList(TournamentMatch $match, string $message): RedirectResponse
    {
        return redirect()->route('referee', ['tournament' => $match->tournament->slug])->with('status', $message);
    }

    /** @return array{id:int, label:string, court:?string, time:?string, names:array{0:string,1:string}, score:?string, pending:?string, submitted_by_player:bool} */
    private function row(TournamentMatch $m): array
    {
        $names = [1 => '—', 2 => '—'];
        foreach ($m->participants as $p) {
            $names[$p->slot] = $p->entry?->display_name ?? __('To be decided');
        }
        $line = function (?MatchResult $r) {
            if (! $r) {
                return null;
            }
            $s = $r->scores ?? [];
            if (! empty($s['sets'])) {
                return collect($s['sets'])->map(fn ($set) => $set[0].'–'.$set[1])->join('  ');
            }

            return isset($s['slot1'], $s['slot2']) ? $s['slot1'].' – '.$s['slot2'] : SiteFormat::outcome($r->outcome->value);
        };
        $pending = $m->relationLoaded('results') ? $m->results->first() : $m->pendingResult();

        return [
            'id' => $m->id,
            'label' => $m->displayLabel(),
            'court' => $m->location,
            'time' => $m->scheduled_at?->timezone($m->tournament->timezone ?: config('app.timezone'))->format('H:i'),
            'names' => [$names[1], $names[2]],
            'score' => $line($m->approvedResult),
            'pending' => $line($pending),
            'submitted_by_player' => $pending?->submitted_as === 'participant',
        ];
    }
}
