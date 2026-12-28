<?php

namespace App\Http\Controllers\Site;

use App\Enums\SeasonStatus;
use App\Http\Controllers\Controller;
use App\Models\PointsRuleSet;
use App\Models\Season;
use App\Models\Sport;
use App\Services\PointsService;
use App\Services\TeamStandingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Leaderboards per discipline, for the active season, a closed season or all time, plus team
 * records (wins, draws, losses, titles) for disciplines played by teams. The rows are
 * the app's (PointsService::leaderboard): points from approved results only, names as each
 * player's privacy settings allow.
 */
class RankingsController extends Controller
{
    public function __construct(private readonly PointsService $points) {}

    public function __invoke(Request $request): View
    {
        $data = $request->validate([
            'sport' => ['nullable', 'string', 'max:64'],
            'discipline' => ['nullable', 'string', 'max:80'],
            'season' => ['nullable', 'string', 'max:20'],
            'view' => ['nullable', 'in:players,teams'],
        ]);
        $user = $request->user();

        $sports = Sport::query()
            ->active()
            ->with(['disciplines' => fn ($q) => $q->where('is_active', true)->orderBy('id')])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Sport $s) => $s->disciplines->isNotEmpty())
            ->values();
        $disciplines = $sports->flatMap(fn (Sport $s) => $s->disciplines->each(fn ($d) => $d->setRelation('sport', $s)));

        $hasTable = fn ($d) => PointsRuleSet::where('discipline_id', $d->id)->where('status', 'published')->exists();
        // Chosen in the link; a sport alone opens its discipline that has points (else its first).
        $discipline = isset($data['sport'], $data['discipline'])
            ? $disciplines->first(fn ($d) => $d->sport->slug === $data['sport'] && $d->slug === $data['discipline'])
            : null;
        if (! $discipline && isset($data['sport'])) {
            $ofSport = $disciplines->filter(fn ($d) => $d->sport->slug === $data['sport']);
            $discipline = $ofSport->first($hasTable) ?? $ofSport->first();
        }
        // Else one of the signed-in player's disciplines, else one with points, else the first.
        if (! $discipline && $user) {
            $mine = $user->disciplines()->pluck('disciplines.id');
            $discipline = $disciplines->first(fn ($d) => $mine->contains($d->id));
        }
        // Otherwise open on a discipline that has a published points table, so the page isn't empty.
        $discipline ??= $disciplines->first($hasTable) ?? $disciplines->first();

        $seasons = Season::whereIn('status', [SeasonStatus::Active->value, SeasonStatus::Closed->value])->orderByDesc('starts_on')->get();
        $active = $seasons->firstWhere('status', SeasonStatus::Active);
        $season = match (true) {
            ($data['season'] ?? null) === 'all' => null,
            isset($data['season']) => $seasons->firstWhere('id', (int) $data['season']) ?? $active,
            default => $active,
        };

        $rows = $discipline ? $this->points->leaderboard($discipline->id, $season?->id) : [];
        // Team records for disciplines played by teams or pairs (TeamStandingsService).
        $hasTeams = $discipline && array_intersect(['team', 'pair'], $discipline->registration_types ?? []) !== [];
        $view = $hasTeams && ($data['view'] ?? null) === 'teams' ? 'teams' : 'players';
        $myTeams = $user ? $user->activeMemberships()->pluck('team_id')->map(fn ($id) => (int) $id)->all() : [];
        $teamRows = $view === 'teams'
            ? array_map(fn ($r) => $r + ['is_mine' => in_array($r['team_id'], $myTeams, true)], app(TeamStandingsService::class)->table($discipline->id, $season?->id))
            : [];

        return view('site.rankings', [
            'sports' => $sports,
            'discipline' => $discipline,
            'seasons' => $seasons,
            'season' => $season,
            'rows' => array_map(fn ($r) => [
                'rank' => $r['rank'],
                'username' => $r['username'],
                'name' => $r['name'],
                'avatar_url' => $r['avatar_url'],
                'points' => $r['points'],
                'wins' => $r['wins'],
                'tournaments' => $r['tournaments'],
                'is_me' => $user?->id === $r['user_id'],
            ], $rows),
            'hasRules' => $discipline && PointsRuleSet::where('discipline_id', $discipline->id)->where('status', '!=', 'draft')->exists(),
            'chosen' => isset($data['sport']) || isset($data['season']) || $view === 'teams',
            'hasTeams' => $hasTeams,
            'view' => $view,
            'teamRows' => $teamRows,
        ]);
    }
}
