@php
    $scopeLabels = [
        'upcoming' => __('Upcoming'),
        'past' => __('Past'),
        'mine' => __('My tournaments'),
        'for_me' => __('For you'),
    ];
    // Filters keep each other: switching list keeps the sport, switching sport keeps the list.
    $link = fn (array $change) => route('tournaments.index', array_filter(array_merge([
        'scope' => $scope === 'upcoming' ? null : $scope,
        'sport' => $sport?->slug,
        'open' => $openOnly ? 1 : null,
    ], $change)));
    $title = $sport ? __(':sport tournaments', ['sport' => $sport->localizedName()]) : __('Tournaments');
@endphp
<x-site.layout :title="$title"
    :description="__('Find football, padel, cue sports and e-sports tournaments near you. Free to join, with points from approved results.')"
    :noindex="$page->currentPage() > 1 || in_array($scope, ['mine', 'for_me'], true)">
    <div class="page py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-title1">{{ $title }}</h1>
            <p class="t-subhead mt-2 text-text-2">{{ __('Register, check in at the venue and earn points from approved results.') }}</p>
        </header>

        {{-- List: upcoming, past, and for signed-in players their own and their sports. --}}
        <nav aria-label="{{ __('Tournament lists') }}" class="rail -mx-4 mb-4 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
            @foreach ($scopes as $s)
                <a href="{{ $link(['scope' => $s === 'upcoming' ? null : $s, 'open' => in_array($s, ['upcoming', 'for_me'], true) && $openOnly ? 1 : null]) }}"
                   class="chip shrink-0" @if ($scope === $s) aria-current="page" @endif>
                    {{ $scopeLabels[$s] }}
                </a>
            @endforeach
        </nav>

        {{-- Sport filter, plus "registration open" for lists that can have open tournaments. --}}
        <div class="rail -mx-4 mb-8 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:scroll-px-0 sm:px-0" role="group" aria-label="{{ __('Filter') }}">
            <a href="{{ $link(['sport' => null]) }}" class="chip shrink-0" @if (! $sport) aria-current="true" @endif>{{ __('All') }}</a>
            @foreach ($sports as $s)
                <a href="{{ $link(['sport' => $s->slug]) }}" class="chip shrink-0" @if ($sport?->is($s)) aria-current="true" @endif>
                    <x-site.icon :name="'sport-'.$s->icon" class="size-4" />{{ $s->localizedName() }}
                </a>
            @endforeach
            @if (in_array($scope, ['upcoming', 'for_me'], true))
                <span class="mx-1 hidden w-px self-stretch bg-line sm:block" aria-hidden="true"></span>
                <a href="{{ $link(['open' => $openOnly ? null : 1]) }}" class="chip shrink-0" aria-pressed="{{ $openOnly ? 'true' : 'false' }}">
                    <x-site.icon name="check" class="size-4" />{{ __('Registration open') }}
                </a>
            @endif
        </div>

        @if (count($tournaments))
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tournaments as $t)
                    <li class="flex"><x-site.tournament-card :t="$t" :wide="true" class="w-full" /></li>
                @endforeach
            </ul>

            @if ($page->hasPages())
                <nav aria-label="{{ __('Pages') }}" class="mt-10 flex items-center justify-between gap-4">
                    @if ($page->onFirstPage())
                        <span class="btn btn-secondary btn-compact pointer-events-none opacity-40" aria-disabled="true"><x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Previous') }}</span>
                    @else
                        <a href="{{ $page->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-compact"><x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Previous') }}</a>
                    @endif
                    <span class="t-footnote text-text-2">{{ __('Page :current of :total', ['current' => $page->currentPage(), 'total' => $page->lastPage()]) }}</span>
                    @if ($page->hasMorePages())
                        <a href="{{ $page->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-compact">{{ __('Next') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" /></a>
                    @else
                        <span class="btn btn-secondary btn-compact pointer-events-none opacity-40" aria-disabled="true">{{ __('Next') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" /></span>
                    @endif
                </nav>
            @endif
        @else
            @php
                [$emptyTitle, $emptyBody] = match (true) {
                    $scope === 'mine' => [__('No tournaments yet'), __("You haven't registered for a tournament yet.")],
                    $scope === 'for_me' && ! $hasSports => [__('Pick your sports'), __('Select what you play to see relevant tournaments.')],
                    $scope === 'past' => [__('No past tournaments'), __('Finished tournaments and their results will appear here.')],
                    $sport !== null || $openOnly => [__('No tournaments match'), __('Try another sport or show all tournaments.')],
                    default => [__('No tournaments yet'), __('Published tournaments appear here. Check back soon.')],
                };
            @endphp
            <x-site.empty-state icon="trophy" :title="$emptyTitle" :body="$emptyBody">
                @if ($scope === 'for_me' && ! $hasSports)
                    <a href="{{ route('onboarding.sports') }}" class="btn btn-primary">{{ __('Choose sports') }}</a>
                @elseif ($sport !== null || $openOnly)
                    <a href="{{ route('tournaments.index', array_filter(['scope' => $scope === 'upcoming' ? null : $scope])) }}" class="btn btn-secondary">{{ __('Show all tournaments') }}</a>
                @elseif ($scope === 'mine')
                    <a href="{{ route('tournaments.index') }}" class="btn btn-primary">{{ __('Browse tournaments') }}</a>
                @endif
            </x-site.empty-state>
        @endif
    </div>
</x-site.layout>
