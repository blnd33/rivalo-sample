<?php

namespace App\Queries;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Public tournament lists, shared by the app's API and the player website so both always show
 * the same tournaments in the same order. Drafts are never included.
 *
 * Scopes: upcoming (not completed or cancelled, soonest first), past, mine (the user is on an
 * active entry), for_me (upcoming in the user's chosen sports and games).
 */
final class TournamentListing
{
    public const SCOPES = ['upcoming', 'past', 'mine', 'for_me'];

    /**
     * @param  array{sport_id?: ?int, discipline_id?: ?int, status?: ?string, scope?: ?string}  $filters
     * @return Builder<Tournament>
     */
    public static function query(array $filters = [], ?User $user = null): Builder
    {
        $scope = $filters['scope'] ?? 'upcoming';
        if ($user === null && in_array($scope, ['mine', 'for_me'], true)) {
            throw new \InvalidArgumentException("The '{$scope}' list needs a signed-in user.");
        }

        $finished = [TournamentStatus::Completed->value, TournamentStatus::Cancelled->value];

        $query = Tournament::query()
            ->visibleToPublic()
            ->with(['sport', 'discipline'])
            ->withCount(['reservedEntries', 'waitlistedEntries'])
            ->when($filters['sport_id'] ?? null, fn ($q, $v) => $q->where('sport_id', $v))
            ->when($filters['discipline_id'] ?? null, fn ($q, $v) => $q->where('discipline_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v));

        match ($scope) {
            'upcoming' => $query->whereNotIn('status', $finished)
                ->orderByRaw('starts_at IS NULL')->orderBy('starts_at'),
            'past' => $query->whereIn('status', $finished)
                ->orderByDesc('starts_at'),
            'mine' => $query->whereHas('entries', fn ($q) => $q
                ->whereIn('registration_status', RegistrationStatus::activeValues())
                ->whereHas('activeMembers', fn ($m) => $m->where('user_id', $user->id)))
                ->orderBy('starts_at'),
            'for_me' => $query->whereIn('discipline_id', $user->disciplines()->pluck('disciplines.id'))
                ->whereNotIn('status', $finished)
                ->orderBy('starts_at'),
        };

        return $query;
    }
}
