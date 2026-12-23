<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Models\MatchResult;
use App\Models\TournamentEntryMember;
use App\Models\TournamentMatch;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A player's match results and head-to-head records, read from referee-approved results only
 * (completed matches with an approved result, in public tournaments and stages). Byes,
 * unplayed and pending matches are never listed. Scores are shown from the player's side
 * (their score first). Counts only rosters the player is still on, as PlayerStatsService does.
 * Read-only: nothing here changes results or points.
 */
class MatchHistoryService
{
    public const RECENT = 10;

    /**
     * The player's latest approved results, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function recent(User $user, int $limit = self::RECENT): array
    {
        $entryIds = $this->entryIds($user);

        return $this->approvedMatches($entryIds)
            ->limit($limit)
            ->get()
            ->map(fn (TournamentMatch $m) => $this->row($m, $entryIds))
            ->all();
    }

    /**
     * Every approved match between two players (on opposite sides), newest first, with totals
     * from the first player's side.
     *
     * @return array{wins: int, losses: int, draws: int, matches: list<array<string, mixed>>}
     */
    public function headToHead(User $a, User $b): array
    {
        $aEntries = $this->entryIds($a);
        $bEntries = $this->entryIds($b);
        if ($aEntries->isEmpty() || $bEntries->isEmpty()) {
            return ['wins' => 0, 'losses' => 0, 'draws' => 0, 'matches' => []];
        }

        $rows = $this->approvedMatches($aEntries)
            ->whereHas('participants', fn ($q) => $q->whereIn('tournament_entry_id', $bEntries))
            ->limit(100)
            ->get()
            // The same entry on both sides can't happen; teammates (same entry) are not opponents.
            ->filter(fn (TournamentMatch $m) => $m->participants->pluck('tournament_entry_id')->intersect($aEntries)->isNotEmpty()
                && $m->participants->pluck('tournament_entry_id')->intersect($bEntries)->isNotEmpty()
                && $m->participants->firstWhere(fn ($p) => $aEntries->contains($p->tournament_entry_id))?->slot
                    !== $m->participants->firstWhere(fn ($p) => $bEntries->contains($p->tournament_entry_id))?->slot)
            ->map(fn (TournamentMatch $m) => $this->row($m, $aEntries))
            ->values();

        return [
            'wins' => $rows->where('outcome', 'win')->count(),
            'losses' => $rows->where('outcome', 'loss')->count(),
            'draws' => $rows->where('outcome', 'draw')->count(),
            'matches' => $rows->all(),
        ];
    }

    /** @return Collection<int, int> */
    private function entryIds(User $user): Collection
    {
        return TournamentEntryMember::where('user_id', $user->id)->where('is_active', true)
            ->pluck('tournament_entry_id')->map(fn ($id) => (int) $id);
    }

    private function approvedMatches(Collection $entryIds)
    {
        return TournamentMatch::query()
            ->where('matches.status', MatchStatus::Completed->value)
            ->whereNotNull('matches.approved_result_id')
            ->whereHas('participants', fn ($q) => $q->whereIn('tournament_entry_id', $entryIds->isEmpty() ? [0] : $entryIds))
            ->whereHas('tournament', fn ($q) => $q->where('status', '!=', TournamentStatus::Draft->value))
            ->whereHas('stage', fn ($q) => $q->where('status', '!=', StageStatus::Draft->value))
            ->with(['participants.entry:id,display_name', 'approvedResult', 'tournament:id,slug,name,status'])
            ->leftJoin('match_results as approved', 'approved.id', '=', 'matches.approved_result_id')
            ->select('matches.*')
            ->orderByDesc('approved.reviewed_at')
            ->orderByDesc('matches.id');
    }

    /** One match from the player's side. */
    private function row(TournamentMatch $m, Collection $myEntries): array
    {
        $mine = $m->participants->first(fn ($p) => $myEntries->contains((int) $p->tournament_entry_id));
        $theirs = $m->participants->first(fn ($p) => $p->slot !== $mine?->slot);
        $result = $m->approvedResult;

        $outcome = match (true) {
            (bool) $m->is_draw => 'draw',
            $m->winner_entry_id !== null && $m->winner_entry_id === $mine?->tournament_entry_id => 'win',
            default => 'loss',
        };

        return [
            'match_id' => $m->id,
            'tournament' => ['slug' => $m->tournament->slug, 'name' => $m->tournament->name],
            'label' => TournamentMatch::translateLabel($m->label),
            'me' => $mine?->entry?->display_name,
            'opponent' => $theirs?->entry?->display_name,
            'outcome' => $outcome,
            'result_type' => $result->outcome->value,
            'score_line' => $this->scoreFor($result, $mine?->slot ?? 1),
            'played_at' => ($result->reviewed_at ?? $m->scheduled_at)?->toIso8601String(),
        ];
    }

    /** The score with the player's side first. */
    private function scoreFor(MatchResult $result, int $slot): string
    {
        $s = $result->scores ?? [];
        if ($slot === 2 && ! empty($s['sets'])) {
            return implode('  ', array_map(fn ($set) => $set[1].'-'.$set[0], $s['sets']));
        }
        if ($slot === 2 && isset($s['slot1'], $s['slot2'])) {
            return $s['slot2'].' – '.$s['slot1'];
        }

        return $result->scoreLine();
    }
}
