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
        'city' => $city,
        'when' => $when,
    ], $change)));
    $whenLabels = ['today' => __('Today'), 'week' => __('Next 7 days'), 'month' => __('Next 30 days')];
    $filtered = $sport !== null || $openOnly || $city !== null || $when !== null;
    $title = $sport ? __(':sport tournaments', ['sport' => $sport->localizedName()]) : __('Tournaments');
@endphp
<x-site.layout :title="$title"
    :description="__('Find football, padel, cue sports and e-sports tournaments near you. Free to join, with points from approved results.')"
    :noindex="$page->currentPage() > 1 || in_array($scope, ['mine', 'for_me'], true)">
    <div class="page py-6 sm:py-10">
        <header class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="t-large-title">{{ $title }}</h1>
                <p class="t-subhead mt-2 text-text-2">{{ __('Register, check in at the venue and earn points from approved results.') }}</p>
            </div>
            <a href="{{ route('venues.index') }}" class="btn btn-secondary btn-compact"><x-site.icon name="map-pin" class="size-4" />{{ __('Venues') }}</a>
        </header>

        {{-- List: upcoming, past, and for signed-in players their own and their sports. --}}
        <nav aria-label="{{ __('Tournament lists') }}" class="rail -mx-4 mb-4 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
            @foreach ($scopes as $s)
                <a href="{{ $link(['scope' => $s === 'upcoming' ? null : $s, 'open' => in_array($s, ['upcoming', 'for_me'], true) && $openOnly ? 1 : null, 'when' => $s === 'past' ? null : $when]) }}"
                   class="chip shrink-0" @if ($scope === $s) aria-current="page" @endif>
                    {{ $scopeLabels[$s] }}
                </a>
            @endforeach
        </nav>

        {{-- City and dates: a small form that also works without JavaScript. --}}
        @if (count($cities) || $scope !== 'past')
            <form method="GET" action="{{ route('tournaments.index') }}" class="mb-4 flex flex-wrap items-end gap-3" data-autosubmit>
                @foreach (array_filter(['scope' => $scope === 'upcoming' ? null : $scope, 'sport' => $sport?->slug, 'open' => $openOnly ? 1 : null]) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                @if (count($cities))
                    <label class="min-w-40 flex-1 sm:max-w-56">
                        <span class="field-label">{{ __('City') }}</span>
                        <select name="city" class="field-input">
                            <option value="">{{ __('All cities') }}</option>
                            @foreach ($cities as $c)
                                <option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if ($scope !== 'past')
                    <label class="min-w-40 flex-1 sm:max-w-56">
                        <span class="field-label">{{ __('When') }}</span>
                        <select name="when" class="field-input">
                            <option value="">{{ __('Any time') }}</option>
                            @foreach ($whenLabels as $value => $label)
                                <option value="{{ $value }}" @selected($when === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button type="submit" class="btn btn-secondary btn-compact" data-autosubmit-button>{{ __('Apply') }}</button>
            </form>
        @endif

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

            <x-site.pager :page="$page" />
        @else
            @php
                [$emptyTitle, $emptyBody] = match (true) {
                    $scope === 'mine' => [__('No tournaments yet'), __("You haven't registered for a tournament yet.")],
                    $scope === 'for_me' && ! $hasSports => [__('Pick your sports'), __('Select what you play to see relevant tournaments.')],
                    $scope === 'past' => [__('No past tournaments'), __('Finished tournaments and their results will appear here.')],
                    $filtered => [__('No tournaments match'), __('Try other filters or show all tournaments.')],
                    default => [__('No tournaments yet'), __('Published tournaments appear here. Check back soon.')],
                };
            @endphp
            <x-site.empty-state icon="trophy" :title="$emptyTitle" :body="$emptyBody">
                @if ($scope === 'for_me' && ! $hasSports)
                    <a href="{{ route('onboarding.sports') }}" class="btn btn-primary">{{ __('Choose sports') }}</a>
                @elseif ($filtered)
                    <a href="{{ route('tournaments.index', array_filter(['scope' => $scope === 'upcoming' ? null : $scope])) }}" class="btn btn-secondary">{{ __('Show all tournaments') }}</a>
                @elseif ($scope === 'mine')
                    <a href="{{ route('tournaments.index') }}" class="btn btn-primary">{{ __('Browse tournaments') }}</a>
                @endif
            </x-site.empty-state>
        @endif
    </div>
</x-site.layout>
