<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\NewsArticleResource;
use App\Http\Resources\TournamentResource;
use App\Models\NewsArticle;
use App\Models\Sport;
use App\Models\TournamentEntry;
use App\Queries\TournamentListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Website home, laid out like the app's Home tab: featured news, the player's next tournament,
 * sport shortcuts, tournaments with registration open, upcoming tournaments and the latest news.
 *
 * Everything shown comes from the same whitelisted API Resources as the app
 * (TournamentResource, NewsArticleResource), so no private field can reach the page.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $locale = app()->getLocale();

        $featured = NewsArticle::query()
            ->visibleTo($locale)
            ->where('is_featured', true)
            ->with(['sport', 'tournament'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(5)
            ->get();

        $latestNews = NewsArticle::query()
            ->visibleTo($locale)
            ->whereNotIn('id', $featured->pluck('id'))
            ->with(['sport', 'tournament'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(4)
            ->get();

        $openNow = TournamentListing::query(['status' => TournamentStatus::RegistrationOpen->value])->limit(10)->get();

        // Signed-in players who chose their sports see upcoming tournaments for those sports.
        $hasSports = $user && $user->disciplines()->exists();
        $next = $user ? $this->nextTournament($request) : null;
        $upcoming = TournamentListing::query(['scope' => $hasSports ? 'for_me' : 'upcoming'], $user)
            ->whereNotIn('tournaments.id', $openNow->pluck('id')->push($next['tournament']['id'] ?? null)->filter())
            ->limit(10)
            ->get();

        $sports = Sport::query()
            ->active()
            ->whereHas('disciplines', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'name_translations', 'icon']);

        return view('site.home', [
            'user' => $user,
            'hasSports' => $hasSports,
            'next' => $next,
            'featured' => NewsArticleResource::collection($featured)->resolve($request),
            'latestNews' => NewsArticleResource::collection($latestNews)->resolve($request),
            'openNow' => TournamentResource::collection($openNow)->resolve($request),
            'upcoming' => TournamentResource::collection($upcoming)->resolve($request),
            'sports' => $sports,
        ]);
    }

    /**
     * The signed-in player's soonest tournament they are entered in (reserved or waitlisted),
     * with their registration status. Null when there is none.
     *
     * @return array{tournament: array, registration_status: string, waitlist_position: ?int}|null
     */
    private function nextTournament(Request $request): ?array
    {
        $tournament = TournamentListing::query(['scope' => 'mine'], $request->user())
            ->whereNotIn('status', [TournamentStatus::Completed->value, TournamentStatus::Cancelled->value])
            ->orderByRaw('starts_at IS NULL')
            ->first();
        if (! $tournament) {
            return null;
        }

        $entry = TournamentEntry::query()
            ->where('tournament_id', $tournament->id)
            ->whereIn('registration_status', RegistrationStatus::activeValues())
            ->whereHas('activeMembers', fn ($m) => $m->where('user_id', $request->user()->id))
            ->first(['id', 'registration_status', 'waitlist_position']);

        return [
            'tournament' => TournamentResource::make($tournament)->resolve($request),
            'registration_status' => $entry?->registration_status->value ?? 'reserved',
            'waitlist_position' => $entry?->waitlist_position,
        ];
    }
}
