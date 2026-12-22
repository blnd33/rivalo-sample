<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SeasonStatus;
use App\Http\Controllers\Controller;
use App\Models\MatchResult;
use App\Models\PointsLedgerEntry;
use App\Models\PointsRuleSet;
use App\Models\Season;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Queries\TournamentFixtures;
use App\Services\EvidenceService;
use App\Services\PointsService;
use App\Services\ResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Fixtures, results, disputes and leaderboards for the app. Only published fixtures and approved
 * results are public. A submitted (unreviewed) result is visible only to the two sides and staff.
 */
class CompetitionController extends Controller
{
    public function __construct(
        private readonly ResultService $results,
        private readonly PointsService $points,
        private readonly TournamentFixtures $fixtures,
    ) {}

    public function fixtures(Request $request, Tournament $tournament): JsonResponse
    {
        abort_unless($tournament->status->isPublic(), 404);

        return response()->json(['data' => $this->fixtures->forTournament($tournament, $request->user())]);
    }

    public function match(Request $request, TournamentMatch $match): JsonResponse
    {
        $json = $this->fixtures->match($match, $request->user());
        abort_if($json === null, 404);

        return response()->json(['data' => $json]);
    }

    public function submitResult(Request $request, TournamentMatch $match): JsonResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['normal', 'walkover', 'forfeit', 'no_show'])],
            'slot1' => ['nullable', 'integer', 'min:0', 'max:999'],
            'slot2' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets' => ['nullable', 'array', 'max:9'],
            'sets.*' => ['array', 'size:2'],
            'sets.*.*' => ['integer', 'min:0', 'max:999'],
            'winner_slot' => ['nullable', Rule::in([1, 2])],
            'note' => ['nullable', 'string', 'max:500'],
            ...EvidenceService::rules(),
        ]);
        $this->results->submit($match, $request->user(), $data, $request->file('photos', []));

        return $this->match($request, $match->fresh());
    }

    public function dispute(Request $request, MatchResult $result): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000'], ...EvidenceService::rules()]);
        $dispute = $this->results->dispute($result, $request->user(), $data['reason'], $request->file('photos', []));

        return response()->json(['data' => ['id' => $dispute->id, 'status' => $dispute->status->value]], 201);
    }

    public function leaderboard(Request $request): JsonResponse
    {
        $data = $request->validate([
            'discipline_id' => ['required', 'integer', 'exists:disciplines,id'],
            'season_id' => ['nullable', 'integer', 'exists:seasons,id'],
        ]);
        $user = $request->user();
        $rows = $this->points->leaderboard((int) $data['discipline_id'], isset($data['season_id']) ? (int) $data['season_id'] : null);

        return response()->json([
            'data' => array_map(fn ($r) => [
                'rank' => $r['rank'],
                'user' => ['username' => $r['username'], 'name' => $r['name'], 'avatar_url' => $r['avatar_url']],
                'points' => $r['points'],
                'wins' => $r['wins'],
                'tournaments' => $r['tournaments'],
                'is_me' => $user?->id === $r['user_id'],
            ], $rows),
            'meta' => [
                'has_published_rules' => PointsRuleSet::where('discipline_id', $data['discipline_id'])->where('status', '!=', 'draft')->exists(),
            ],
        ]);
    }

    public function seasons(): JsonResponse
    {
        return response()->json([
            'data' => Season::whereIn('status', [SeasonStatus::Active->value, SeasonStatus::Closed->value])
                ->orderByDesc('starts_on')
                ->get()
                ->map(fn (Season $s) => ['id' => $s->id, 'name' => $s->name, 'status' => $s->status->value, 'starts_on' => $s->starts_on?->toDateString(), 'ends_on' => $s->ends_on?->toDateString()]),
        ]);
    }

    /** My points: total and every award with its reason. */
    public function myPoints(Request $request): JsonResponse
    {
        $user = $request->user();
        $rows = PointsLedgerEntry::with('tournament:id,slug,name')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(200)
            ->get();

        return response()->json([
            'data' => [
                'total' => $this->points->totalFor($user),
                'history' => $rows->map(fn (PointsLedgerEntry $r) => [
                    'id' => $r->id,
                    'points' => $r->points_delta,
                    'award_type' => $r->award_type,
                    'reason' => $r->reason,
                    'tournament' => $r->tournament ? ['slug' => $r->tournament->slug, 'name' => $r->tournament->name] : null,
                    'created_at' => $r->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }
}
