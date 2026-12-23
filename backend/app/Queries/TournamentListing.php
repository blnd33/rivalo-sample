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

    /** Date filters for lists of tournaments still to come: today, the next 7 days, the next 30 days. */
    public const WHEN = ['today', 'week', 'month'];

    /**
     * City matches the tournament's city, ignoring case. "When" keeps tournaments starting in
     * that period, plus those already under way (a weekend event that started yesterday).
     *
     * @param  array{sport_id?: ?int, discipline_id?: ?int, status?: ?string, scope?: ?string, city?: ?string, when?: ?string}  $filters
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
            ->when($filters['venue_id'] ?? null, fn ($q, $v) => $q->where('venue_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->whereRaw('LOWER(city) = ?', [mb_strtolower(trim($v))]))
            ->when(in_array($filters['when'] ?? null, self::WHEN, true), function ($q) use ($filters) {
                $end = match ($filters['when']) {
                    'today' => now()->endOfDay(),
                    'week' => now()->addDays(7)->endOfDay(),
                    'month' => now()->addDays(30)->endOfDay(),
                };
                $q->where(fn ($w) => $w->whereBetween('starts_at', [now()->startOfDay(), $end])
                    ->orWhere('status', TournamentStatus::InProgress->value));
            });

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

    /**
     * Cities with tournaments still to come, for the city filter.
     *
     * @return list<string>
     */
    public static function cities(): array
    {
        return Tournament::query()->visibleToPublic()
            ->whereNotIn('status', [TournamentStatus::Completed->value, TournamentStatus::Cancelled->value])
            ->whereNotNull('city')->where('city', '!=', '')
            ->pluck('city')
            ->map(fn ($c) => trim($c))
            ->unique(fn ($c) => mb_strtolower($c))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }
}
