<?php

namespace App\Http\Controllers\Site;

use App\Enums\NewsCategory;
use App\Http\Controllers\Controller;
use App\Http\Resources\NewsArticleResource;
use App\Models\NewsArticle;
use App\Models\Sport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public news: the list (by category and sport) and an article. Same rules as the app's
 * NewsController: only published articles for the reader's language, shown through
 * NewsArticleResource (no author or other staff fields).
 */
class NewsController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        $data = $request->validate([
            'category' => ['nullable', Rule::in(NewsCategory::values())],
            'sport' => ['nullable', 'string', 'max:64'],
        ]);

        $sports = Sport::query()->active()->orderBy('sort_order')->get(['id', 'slug', 'name', 'name_translations', 'icon']);
        $sport = isset($data['sport']) ? $sports->firstWhere('slug', $data['sport']) : null;
        $category = $data['category'] ?? null;

        $page = NewsArticle::query()
            ->visibleTo(app()->getLocale())
            ->with(['sport', 'tournament'])
            ->when($category, fn ($q, $v) => $q->where('category', $v))
            ->when($sport, fn ($q) => $q->where('sport_id', $sport->id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('site.news.index', [
            'articles' => NewsArticleResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'categories' => NewsCategory::cases(),
            'category' => $category,
            'sports' => $sports,
            'sport' => $sport,
        ]);
    }

    public function show(Request $request, NewsArticle $article): View
    {
        abort_unless($article->isVisibleTo(app()->getLocale()), 404);

        $related = NewsArticle::query()
            ->visibleTo(app()->getLocale())
            ->whereKeyNot($article->id)
            ->when($article->sport_id, fn ($q) => $q->where('sport_id', $article->sport_id))
            ->with(['sport', 'tournament'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('site.news.show', [
            'a' => NewsArticleResource::make($article->load(['sport', 'tournament']))->detailed()->resolve($request),
            'related' => NewsArticleResource::collection($related)->resolve($request),
        ]);
    }
}
