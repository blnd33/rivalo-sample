<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Small static website pages and the policy pages. */
class PageController extends Controller
{
    /** Shown by the service worker when there is no connection. Cached on the device. */
    public function offline(): View
    {
        return view('site.offline');
    }

    /**
     * Terms, Privacy, Community guidelines and seller terms: the published version only, as the
     * app's /api/v1/pages/{slug} serves it. A page that was never published answers 404 with a
     * "not published yet" message; drafts never show.
     */
    public function legal(string $slug): Response
    {
        $page = Page::where('slug', $slug)->where('current_version', '>', 0)->with('currentVersion')->first();
        if (! $page?->currentVersion) {
            abort_unless(in_array($slug, [Page::TERMS, Page::PRIVACY, Page::GUIDELINES, Page::SELLER_TERMS], true), 404);

            return response()->view('site.legal.unpublished', ['slug' => $slug], 404);
        }

        $text = $page->currentVersion->localized(app()->getLocale());

        return response()->view('site.legal.show', [
            'slug' => $page->slug,
            'title' => $text['title'],
            'body' => $text['body'],
            'translationPending' => $text['fallback'],
            'version' => $page->current_version,
            'publishedAt' => $page->published_at?->toIso8601String(),
            // Never claims approval that was not recorded by staff for this exact version.
            'pendingLegalReview' => $page->legalStatus() === 'pending',
        ]);
    }

    /** Fallback titles while a page is unpublished, matching the app. */
    public static function legalTitle(string $slug): string
    {
        return match ($slug) {
            Page::TERMS => __('Terms of use'),
            Page::PRIVACY => __('Privacy policy'),
            Page::GUIDELINES => __('Community guidelines'),
            default => __('Seller terms'),
        };
    }
}
