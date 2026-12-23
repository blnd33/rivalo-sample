<?php

namespace App\Http\Controllers\Site;

use App\Enums\NewsStatus;
use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\Tournament;
use App\Models\Venue;
use App\Services\SellerService;
use Illuminate\Http\Response;

/**
 * sitemap.xml for search engines: the main lists, public tournaments, published news and policy
 * pages. Sample data and drafts are left out. Player profiles and teams are not listed: they
 * are reached through links, so nobody's profile is pushed to search engines by RIVALO itself.
 */
class SitemapController extends Controller
{
    private const LIMIT = 5000;

    public function __invoke(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'changefreq' => 'daily'],
            ['loc' => route('tournaments.index'), 'changefreq' => 'daily'],
            ['loc' => route('rankings'), 'changefreq' => 'daily'],
            ['loc' => route('news.index'), 'changefreq' => 'daily'],
        ]);
        if (SellerService::marketplaceOpen()) {
            $urls->push(['loc' => route('sell'), 'changefreq' => 'monthly']);
        }

        Tournament::query()
            ->where('status', '!=', TournamentStatus::Draft->value)
            ->where('is_sample_data', false)
            ->latest('updated_at')->limit(self::LIMIT)
            ->get(['slug', 'updated_at'])
            ->each(fn ($t) => $urls->push(['loc' => route('tournaments.show', $t->slug), 'lastmod' => $t->updated_at]));

        // Every published article, whatever its language: a reader is shown the ones for theirs.
        NewsArticle::query()
            ->where('status', NewsStatus::Published->value)
            ->where('published_at', '<=', now())
            ->where('is_sample_data', false)
            ->latest('published_at')->limit(self::LIMIT)
            ->get(['slug', 'updated_at'])
            ->each(fn ($a) => $urls->push(['loc' => route('news.show', $a->slug), 'lastmod' => $a->updated_at]));

        Venue::query()->where('is_active', true)->where('is_sample_data', false)->limit(self::LIMIT)
            ->get(['slug', 'updated_at'])
            ->each(fn ($v) => $urls->push(['loc' => route('venues.show', $v->slug), 'lastmod' => $v->updated_at]));

        Page::query()
            ->where('current_version', '>', 0)
            ->whereIn('slug', [Page::TERMS, Page::PRIVACY, Page::GUIDELINES])
            ->get(['slug', 'published_at'])
            ->each(fn ($p) => $urls->push(['loc' => route('legal.show', $p->slug), 'lastmod' => $p->published_at]));

        return response()
            ->view('site.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * robots.txt, built here so the sitemap line carries the real domain. Staff, seller and
     * account areas stay out of search engines (they also need a sign-in).
     */
    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (['/admin', '/seller', '/me', '/sign-in', '/sign-up', '/forgot-password', '/reset-password', '/email/', '/welcome/', '/api/', '/livewire'] as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
