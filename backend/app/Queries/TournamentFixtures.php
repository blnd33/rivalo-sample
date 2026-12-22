<?php

namespace App\Queries;

use App\Enums\DisputeStatus;
use App\Enums\MatchStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ResultStatus;
use App\Enums\StageStatus;
use App\Models\ResultEvidence;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentEntryMember;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\StandingsService;

/**
 * Public competition data for one tournament: the entrant list, published fixtures with
 * standings, and single matches. Shared by the app's API (CompetitionController,
 * TournamentController) and the player website, so both show exactly the same whitelisted fields.
 *
 * Only published or completed stages and approved results are public. A submitted, unreviewed
 * result is shown only to the two sides of the match and to tournament staff.
 */
final class TournamentFixtures
{
    public function __construct(private readonly StandingsService $standings) {}

    /**
     * Entrants with an active registration: names only, reserved places first, then the waitlist.
     *
     * @return list<array{id: int, name: string, status: string, waitlist_position: ?int}>
     */
    public function entrants(Tournament $tournament): array
    {
        return $tournament->entries()
            ->whereIn('registration_status', RegistrationStatus::activeValues())
            ->orderByRaw("CASE WHEN registration_status = 'reserved' THEN 0 ELSE 1 END")
            ->orderBy('reserved_at')
            ->orderBy('waitlist_position')
            ->get(['id', 'display_name', 'registration_status', 'waitlist_position'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'name' => $e->display_name,
                'status' => $e->registration_status->value,
                'waitlist_position' => $e->waitlist_position,
            ])
            ->all();
    }

    /** Published stages with rounds, groups and standings, final placements and the points note. */
    public function forTournament(Tournament $tournament, ?User $user): array
    {
        $myEntries = $this->myEntryIds($user, $tournament);

        $stages = $tournament->stages()
            ->whereIn('status', [StageStatus::Published->value, StageStatus::Completed->value])
            ->with(['groups', 'matches.participants.entry', 'matches.approvedResult', 'matches.group'])
            ->get();
        // Every match belongs to this tournament: share the loaded model instead of one query per match.
        $stages->each(fn (Stage $s) => $s->matches->each->setRelation('tournament', $tournament));

        $set = $tournament->pointsRuleSet;

        return [
            'stages' => $stages->map(fn (Stage $s) => $this->stage($s, $user, $myEntries))->values()->all(),
            'placements_final' => (bool) $tournament->placements_finalized_at,
            'placements' => $tournament->placements_finalized_at
                ? $tournament->entries()->whereNotNull('final_place')->orderBy('final_place')->get(['id', 'display_name', 'final_place'])
                    ->map(fn ($e) => ['place' => $e->final_place, 'entry_id' => $e->id, 'name' => $e->display_name, 'is_mine' => in_array($e->id, $myEntries, true)])
                    ->all()
                : [],
            'points' => [
                'ranking_eligible' => (bool) $tournament->ranking_eligible,
                // Only a published table is mentioned; drafts are staff-only.
                'rule_set' => $set && $set->status->value !== 'draft' ? ['name' => $set->name, 'version' => $set->version] : null,
            ],
        ];
    }

    /** One match with its tournament, for the match page. Null when it is not public. */
    public function match(TournamentMatch $match, ?User $user): ?array
    {
        $match->load(['participants.entry', 'approvedResult', 'stage', 'tournament', 'group']);
        if (! $match->tournament->status->isPublic() || ! $match->stage->isPublic()) {
            return null;
        }

        return $this->matchJson($match, $user, $this->myEntryIds($user, $match->tournament), detailed: true);
    }

    private function stage(Stage $stage, ?User $user, array $myEntries): array
    {
        $rounds = $stage->matches->whereNull('stage_group_id')->groupBy('round')->map(fn ($ms, $round) => [
            'round' => (int) $round,
            'label' => TournamentMatch::translateLabel($ms->first()->label),
            'matches' => $ms->sortBy('position')->map(fn ($m) => $this->matchJson($m, $user, $myEntries))->values()->all(),
        ])->sortKeys()->values()->all();

        return [
            'id' => $stage->id,
            'type' => $stage->type->value,
            'name' => $stage->displayName(),
            'status' => $stage->status->value,
            'standings' => $stage->type->value === 'round_robin' ? $this->standingsJson($stage, null, $myEntries) : null,
            'groups' => $stage->groups->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'standings' => $this->standingsJson($stage, $g, $myEntries),
                'matches' => $stage->matches->where('stage_group_id', $g->id)->map(fn ($m) => $this->matchJson($m, $user, $myEntries))->values()->all(),
            ])->values()->all(),
            'rounds' => $rounds,
            'advance_per_group' => $stage->setting('advance_per_group'),
        ];
    }

    private function standingsJson(Stage $stage, $group, array $myEntries): array
    {
        return array_map(fn ($r) => $r + ['is_mine' => in_array($r['entry_id'], $myEntries, true)], $this->standings->table($stage, $group));
    }

    private function matchJson(TournamentMatch $m, ?User $user, array $myEntries, bool $detailed = false): array
    {
        $result = $m->approvedResult;
        $mySlot = null;
        foreach ($m->participants as $p) {
            if ($p->tournament_entry_id && in_array($p->tournament_entry_id, $myEntries, true)) {
                $mySlot = $p->slot;
            }
        }
        $isStaff = $user && ($user->can('manageFixtures', $m->tournament ?? $m->tournament()->first()) || $user->can('reviewResults', $m->tournament));
        $pending = ($mySlot || $isStaff) ? $m->results()->where('status', ResultStatus::Submitted->value)->first() : null;
        $window = (int) config('rivalo.competition.dispute_window_hours', 48);

        $json = [
            'id' => $m->id,
            'round' => $m->round,
            'position' => $m->position,
            'label' => TournamentMatch::translateLabel($m->label),
            'group' => $m->group?->name,
            'status' => $m->status->value,
            'scheduled_at' => $m->scheduled_at?->toIso8601String(),
            'location' => $m->location,
            'next_match_id' => $m->next_match_id,
            'slots' => collect([1, 2])->map(function ($slot) use ($m) {
                $p = $m->participants->firstWhere('slot', $slot);

                return [
                    'slot' => $slot,
                    'entry_id' => $p?->tournament_entry_id,
                    'name' => $p?->entry?->display_name,
                    'is_winner' => $p && $p->tournament_entry_id && $p->tournament_entry_id === $m->winner_entry_id,
                ];
            })->values()->all(),
            'my_slot' => $mySlot,
            'result' => $result ? [
                'id' => $result->id,
                'outcome' => $result->outcome->value,
                'score_line' => $result->scoreLine(),
                'scores' => $result->scores,
                'winner_slot' => $result->winner_slot,
                'is_draw' => $m->is_draw,
                'approved_at' => $result->reviewed_at?->toIso8601String(),
            ] : null,
            'pending_submission' => $pending ? ['outcome' => $pending->outcome->value, 'score_line' => $pending->scoreLine(), 'by_my_side' => $pending->submitted_by_id === $user?->id] : null,
            'can_submit' => $mySlot !== null && $m->status === MatchStatus::Ready,
            'can_dispute' => $mySlot !== null && $result && $result->reviewed_at
                && $result->reviewed_at->copy()->addHours($window)->isFuture()
                && ! $result->disputes()->where('status', DisputeStatus::Open->value)->exists(),
        ];
        if ($detailed) {
            $json['dispute_window_hours'] = $window;
            $json['tournament'] = ['slug' => $m->tournament->slug, 'name' => $m->tournament->name];
            $json['open_dispute'] = $result && $mySlot ? $result->disputes()->where('status', DisputeStatus::Open->value)->exists() : false;
            // Result photos are private: only players in this match and the tournament's staff see them.
            $json['photos'] = ($mySlot || $isStaff) ? [
                'pending' => $pending ? $this->photoUrls($pending->evidence()->get()) : [],
                'result' => $result ? $this->photoUrls($result->evidence()->whereNull('result_dispute_id')->get()) : [],
            ] : null;
        }

        return $json;
    }

    /** @return list<string> */
    private function photoUrls($evidence): array
    {
        return $evidence->map(fn (ResultEvidence $e) => $e->temporaryUrl())->values()->all();
    }

    /** @return list<int> */
    private function myEntryIds(?User $user, Tournament $tournament): array
    {
        if (! $user) {
            return [];
        }

        return TournamentEntryMember::where('tournament_id', $tournament->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('tournament_entry_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
