<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Models\TournamentEntryMember;
use App\Models\TournamentMatch;
use App\Models\User;

/**
 * A player's career totals for their profile, read from verified records only:
 * - points: the points ledger (awards minus reversals), as on the rankings;
 * - tournaments: completed tournaments where the player's entry kept its place to the end
 *   (not cancelled, withdrawn, rejected, waitlisted or a no-show);
 * - wins: completed matches the player's side won by an approved result (byes do not count;
 *   a walkover counts as a win, as on the bracket).
 * Counts only rosters the player is still on. Read-only: nothing here awards or changes points.
 */
class PlayerStatsService
{
    public function __construct(private readonly PointsService $points) {}

    /** @return array{points: int, tournaments: int, wins: int} */
    public function summary(User $user): array
    {
        // Only rosters the player is still on (a substitute removed before the event played nothing).
        $memberships = TournamentEntryMember::where('user_id', $user->id)->where('is_active', true);
        $entryIds = (clone $memberships)->pluck('tournament_entry_id');

        $tournaments = (clone $memberships)
            ->whereHas('entry', fn ($q) => $q->where('registration_status', RegistrationStatus::Reserved->value))
            ->whereHas('tournament', fn ($q) => $q->where('status', TournamentStatus::Completed->value))
            ->distinct()
            ->count('tournament_id');

        $wins = $entryIds->isEmpty() ? 0 : TournamentMatch::where('status', MatchStatus::Completed->value)
            ->whereNotNull('approved_result_id')
            ->whereIn('winner_entry_id', $entryIds)
            ->count();

        return [
            'points' => $this->points->totalFor($user),
            'tournaments' => $tournaments,
            'wins' => $wins,
        ];
    }
}
