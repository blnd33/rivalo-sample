<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "What do you play?": the sports and games a player follows (same rule as the app). */
class OnboardingController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function edit(Request $request): View
    {
        $sports = Sport::query()
            ->active()
            ->orderBy('sort_order')
            ->with(['disciplines' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->get()
            ->filter(fn (Sport $s) => $s->disciplines->isNotEmpty())
            ->values();

        return view('site.onboarding.sports', [
            'sports' => $sports,
            'selected' => $request->user()->disciplines()->pluck('disciplines.id')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'discipline_ids' => ['nullable', 'array', 'max:30'],
            'discipline_ids.*' => ['integer', 'distinct'],
        ]);

        $this->accounts->syncDisciplines($request->user(), array_map('intval', $data['discipline_ids'] ?? []));

        return redirect()->intended(route('home'))->with('status', __('Your sports are saved.'));
    }
}
