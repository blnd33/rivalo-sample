<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Models\Team;
use App\Models\TournamentEntry;
use App\Models\TournamentMatch;

/**
 * Team records per discipline (and season): tournaments played, matches won, drawn and lost,
 * and titles (first place in a tournament with finalized placements). Built only from
 * referee-approved results, like the player rankings. Byes and unplayed matches do not count.
 *
 * This is a record table, not points: team ranking points need an owner decision (D9), so
 * nothing here awards or invents points. Order: most wins, then titles, then draws, then name;
 * teams equal on wins, titles and draws share a rank.
 */
class TeamStandingsService
{
    /** @return list<array{rank:int, team_id:int, slug:string, name:string, logo_url:?string, tournaments:int, played:int, won:int, drawn:int, lost:int, titles:int}> */
    public function table(int $disciplineId, ?int $seasonId = null, int $limit = 100): array
    {
        $entries = TournamentEntry::query()
            ->whereNotNull('team_id')
            ->where('registration_status', RegistrationStatus::Reserved->value)
            ->whereHas('tournament', fn ($q) => $q->where('discipline_id', $disciplineId)
                ->whereIn('status', [TournamentStatus::InProgress->value, TournamentStatus::Completed->value])
                ->when($seasonId, fn ($s) => $s->where('season_id', $seasonId)))
            ->with('tournament:id,placements_finalized_at')
            ->get(['id', 'team_id', 'tournament_id', 'final_place']);
        if ($entries->isEmpty()) {
            return [];
        }
        $teamOf = $entries->pluck('team_id', 'id')->map(fn ($id) => (int) $id);

        $rows = [];
        foreach ($entries as $e) {
            $row = &$rows[(int) $e->team_id];
            $row ??= ['tournaments' => [], 'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'titles' => 0];
            $row['tournaments'][$e->tournament_id] = true;
            if ($e->final_place === 1 && $e->tournament?->placements_finalized_at) {
                $row['titles']++;
            }
            unset($row);
        }

        TournamentMatch::query()
            ->where('status', MatchStatus::Completed->value)
            ->whereNotNull('approved_result_id')
            ->whereHas('participants', fn ($q) => $q->whereIn('tournament_entry_id', $teamOf->keys()))
            ->with('participants:id,match_id,slot,tournament_entry_id')
            ->get(['id', 'winner_entry_id', 'is_draw'])
            ->each(function (TournamentMatch $m) use ($teamOf, &$rows) {
                foreach ($m->participants as $p) {
                    $team = $teamOf[(int) $p->tournament_entry_id] ?? null;
                    if ($team === null) {
                        continue;
                    }
                    $rows[$team]['played']++;
                    match (true) {
                        (bool) $m->is_draw => $rows[$team]['drawn']++,
                        (int) $m->winner_entry_id === (int) $p->tournament_entry_id => $rows[$team]['won']++,
                        default => $rows[$team]['lost']++,
                    };
                }
            });

        $teams = Team::whereIn('id', array_keys($rows))->get()->filter->isActive()->keyBy('id');
        $list = collect($rows)
            ->filter(fn ($r, $id) => isset($teams[$id]) && $r['played'] > 0)
            ->map(fn ($r, $id) => ['team_id' => (int) $id, 'tournaments' => count($r['tournaments'])] + array_diff_key($r, ['tournaments' => 1]))
            ->sort(fn ($a, $b) => [$b['won'], $b['titles'], $b['drawn'], mb_strtolower($teams[$a['team_id']]->name)]
                <=> [$a['won'], $a['titles'], $a['drawn'], mb_strtolower($teams[$b['team_id']]->name)])
            ->values()
            ->take($limit);

        $out = [];
        foreach ($list as $i => $r) {
            $prev = $out[$i - 1] ?? null;
            $rank = ($prev && [$prev['won'], $prev['titles'], $prev['drawn']] === [$r['won'], $r['titles'], $r['drawn']]) ? $prev['rank'] : $i + 1;
            $t = $teams[$r['team_id']];
            $out[] = ['rank' => $rank, 'team_id' => $t->id, 'slug' => $t->slug, 'name' => $t->name, 'logo_url' => $t->logoUrl()] + $r;
        }

        return $out;
    }
}
