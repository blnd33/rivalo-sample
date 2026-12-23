@php
    use App\Support\SiteFormat;
    use Illuminate\Support\Str;

    $user = auth()->user();
    $tz = $t['timezone'];
    $cap = $t['capacity'];
    $fee = $t['entry_fee'];
    $place = $t['venue_name'] ?: ($t['city'] ?: $t['online_region']);
    $starts = SiteFormat::dateTime($t['starts_at'], $tz);
    $opensAt = SiteFormat::parse($t['registration_opens_at'], $tz);
    $finished = in_array($t['status'], ['completed', 'cancelled'], true);
    $returnPath = '/'.request()->path();

    // Preview card: what, when, where, cost. Only fields the public Resource already shows.
    $summary = collect([$t['discipline']['name'], $starts, $place, $fee['is_paid'] ? $fee['formatted'] : __('Free')])->filter()->implode(' · ');
    $description = Str::limit(trim($summary.'. '.($t['description'] ?? '')), 200);

    $mapsQuery = collect([$t['venue_name'], $t['venue_address'], $t['city']])->filter()->implode(', ');
    $reserved = array_values(array_filter($entrants, fn ($e) => $e['status'] === 'reserved'));
    $waitlist = array_values(array_filter($entrants, fn ($e) => $e['status'] !== 'reserved'));

    $schedule = array_filter([
        [__('Registration opens'), $t['registration_opens_at']],
        [__('Registration closes'), $t['registration_closes_at']],
        [__('Check-in closes'), $t['check_in_closes_at']],
        [__('Starts'), $t['starts_at']],
        [__('Ends'), $t['ends_at']],
    ], fn ($row) => $row[1]);

    // Phones keep the next step in a frosted bar at the bottom (the same action as the registration panel).
    $cta = null;
    if ($myEntry) {
        if ($myEntry['registration_status'] === 'reserved' && ! $myEntry['checked_in_at'] && ! $finished && auth()->check() && collect($myEntry['members'])->contains('user_id', auth()->id())) {
            $cta = ['label' => __('Show check-in code'), 'href' => route('me.ticket', $myEntry['id']), 'title' => __('Your registration'), 'sub' => SiteFormat::entryStatus($myEntry['registration_status'], $myEntry['waitlist_position'])['label']];
        }
    } elseif ($t['registration_is_open']) {
        $sub = $cap['places_left'] > 0 ? SiteFormat::placesLeft($cap['places_left']) : __('Full. New registrations join the waitlist.');
        $href = ! $user ? route('register', ['return' => $returnPath])
            : (! $user->hasVerifiedEmail() ? route('verification.notice') : route('tournaments.register', $t['slug']));
        $cta = ['label' => $cap['places_left'] > 0 ? __('Register') : __('Join waitlist'), 'href' => $href, 'title' => $fee['is_paid'] ? $fee['formatted'] : __('Free'), 'sub' => $sub];
    } elseif ($finished && $hasFixtures) {
        $cta = ['label' => __('See results'), 'href' => route('tournaments.fixtures', $t['slug']), 'title' => $t['status'] === 'cancelled' ? __('This tournament was cancelled.') : __('This tournament has finished.'), 'sub' => null];
    }
@endphp
<x-site.layout :title="$t['name']" :description="$description" :image="$t['cover_url']" :image-alt="$t['name']" type="article">
    <div class="page py-6 sm:py-8">
        <x-site.tournament-header :t="$t" active="overview" :has-fixtures="$hasFixtures" />

        <x-site.event-updates :t="$t" class="mt-6" />

        @include('site.tournaments.partials.mvp')

        @include('site.tournaments.partials.gallery')

        @if ($t['status_reason'])
            <x-site.alert :tone="$t['status'] === 'cancelled' ? 'error' : 'warning'" class="mt-6">
                <strong class="font-semibold">{{ __('Update from the organizers') }}:</strong> {{ $t['status_reason'] }}
            </x-site.alert>
        @endif

        {{-- Key facts --}}
        <dl class="mt-5 grid grid-cols-2 gap-2.5 lg:grid-cols-4">
            <div class="card rounded-[16px] px-4 py-3">
                <dt class="t-footnote text-text-3">{{ __('Starts') }}</dt>
                <dd class="t-headline mt-0.5">{{ $starts ?? __('To be announced') }}</dd>
                @if ($t['starts_at'] && ! $finished)
                    <dd class="mt-1"><a href="{{ route('tournaments.calendar', $t['slug']) }}" class="t-footnote inline-flex min-h-8 items-center gap-1 font-semibold text-tint hover:opacity-80" download><x-site.icon name="calendar" class="size-4" />{{ __('Add to calendar') }}</a></dd>
                @endif
            </div>
            <div class="card rounded-[16px] px-4 py-3">
                <dt class="t-footnote text-text-3">{{ __('Entry') }}</dt>
                <dd @class(['t-headline mt-0.5', 'text-success' => ! $fee['is_paid']])>{{ $fee['is_paid'] ? __(':fee · paid in person', ['fee' => $fee['formatted']]) : __('Free') }}</dd>
            </div>
            <div class="card rounded-[16px] px-4 py-3">
                <dt class="t-footnote text-text-3">{{ __('Entrants') }}</dt>
                <dd class="t-headline mt-0.5">{{ __(':reserved of :max places taken', ['reserved' => $cap['reserved'], 'max' => $cap['max_entrants']]) }}</dd>
                @if ($cap['waitlisted'] > 0)
                    <dd class="t-footnote mt-0.5 text-text-2">{{ __(':count on waitlist', ['count' => $cap['waitlisted']]) }}</dd>
                @endif
            </div>
            <div class="card rounded-[16px] px-4 py-3">
                <dt class="t-footnote text-text-3">{{ __('Format') }}</dt>
                <dd class="t-headline mt-0.5">{{ SiteFormat::format($t['format']) }}</dd>
                <dd class="t-footnote mt-0.5 text-text-2">{{ SiteFormat::registrationType($t['registration_type']) }}</dd>
            </div>
        </dl>

        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
            {{-- Registration panel: first on phones, beside the details on wide screens. --}}
            <aside class="lg:sticky lg:top-24 lg:order-2" aria-labelledby="registration-title">
                <section class="card rounded-[20px] p-5">
                    <h2 id="registration-title" class="t-title3">{{ $myEntry ? __('Your registration') : __('Registration') }}</h2>

                    @error('registration')
                        <x-site.alert tone="error" class="mt-3" role="alert">{{ $message }}</x-site.alert>
                    @enderror

                    @if ($myEntry)
                        @php $mine = SiteFormat::entryStatus($myEntry['registration_status'], $myEntry['waitlist_position']); @endphp
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <x-site.pill :tone="$mine['tone']" :icon="$mine['icon']">{{ $mine['label'] }}</x-site.pill>
                            @if ($myEntry['checked_in_at'])
                                <x-site.pill tone="success" icon="check-circle">{{ __('Checked in at :time', ['time' => SiteFormat::dateTime($myEntry['checked_in_at'], $tz)]) }}</x-site.pill>
                            @endif
                        </div>
                        @if ($myEntry['team'])
                            <p class="t-subhead mt-3 text-text-2">{{ $myEntry['team']['name'] }}</p>
                        @endif
                        @if ($myEntry['registration_status'] === 'reserved' && ! $myEntry['checked_in_at'] && ! $finished)
                            <p class="t-subhead mt-3 text-text-2">
                                {{ $fee['is_paid'] ? __('Next: pay :fee in person and check in with staff before check-in closes.', ['fee' => $fee['formatted']]) : __('Next: check in with staff at the venue before check-in closes.') }}
                            </p>
                            @if (auth()->check() && collect($myEntry['members'])->contains('user_id', auth()->id()))
                                <a href="{{ route('me.ticket', $myEntry['id']) }}" class="btn btn-primary btn-block mt-4"><x-site.icon name="check-circle" class="size-5" />{{ __('Show check-in code') }}</a>
                            @endif
                            @if ($t['starts_at'])
                                <a href="{{ route('tournaments.calendar', $t['slug']) }}" class="btn btn-secondary btn-block mt-2" download><x-site.icon name="calendar" class="size-5" />{{ __('Add to calendar') }}</a>
                            @endif
                        @elseif ($myEntry['registration_status'] !== 'reserved')
                            <p class="t-subhead mt-3 text-text-2">{{ __('If a place opens up, it goes to the next player on the waitlist. We’ll let you know.') }}</p>
                        @endif

                        @if ($canCancel)
                            {{-- Two steps, no JavaScript needed: open, then confirm. --}}
                            <details class="group mt-5 border-t border-separator pt-4">
                                <summary class="btn btn-ghost btn-compact -ms-2 cursor-pointer list-none text-error [&::-webkit-details-marker]:hidden">{{ __('Cancel registration') }}</summary>
                                <form method="POST" action="{{ route('entries.cancel', $myEntry['id']) }}" class="mt-3">
                                    @csrf
                                    <p class="t-headline">{{ __('Cancel registration?') }}</p>
                                    <p class="t-subhead mt-1 text-text-2">{{ $myEntry['registration_status'] === 'reserved' ? __('Your place will be offered to the next entrant on the waitlist.') : __('You will leave the waitlist.') }}</p>
                                    <x-site.field name="reason" :label="__('Reason (optional)')" class="mt-4" maxlength="500" />
                                    <button type="submit" class="btn btn-block mt-4 border border-error/60 bg-error/10 text-error hover:bg-error/20">{{ __('Yes, cancel my registration') }}</button>
                                </form>
                            </details>
                        @elseif (! $finished && $myEntry['registration_status'] !== 'cancelled' && ! $t['registration_is_open'])
                            <p class="t-footnote mt-4 text-text-3">{{ __('Registration has closed. Contact the organizer to withdraw.') }}</p>
                        @endif
                    @elseif ($t['registration_is_open'])
                        <p class="t-subhead mt-2 text-text-2">
                            {{ $cap['places_left'] > 0 ? SiteFormat::placesLeft($cap['places_left']) : __('Full. New registrations join the waitlist.') }}
                            @if ($t['registration_closes_at'])
                                · {{ __('Closes :date', ['date' => SiteFormat::dateTime($t['registration_closes_at'], $tz)]) }}
                            @endif
                        </p>
                        @guest
                            <p class="t-subhead mt-4">{{ __('You need an account to register for tournaments.') }}</p>
                            <div class="mt-4 grid gap-3">
                                <a href="{{ route('register', ['return' => $returnPath]) }}" class="btn btn-primary btn-block">{{ __('Create an account to register') }}</a>
                                <a href="{{ route('login', ['return' => $returnPath]) }}" class="btn btn-secondary btn-block">{{ __('Sign in') }}</a>
                            </div>
                        @else
                            @if (! $user->hasVerifiedEmail())
                                <a href="{{ route('verification.notice') }}" class="btn btn-primary btn-block mt-4">{{ __('Verify your email to register') }}</a>
                            @else
                                <a href="{{ route('tournaments.register', $t['slug']) }}" class="btn btn-primary btn-block mt-4">{{ $cap['places_left'] > 0 ? __('Register') : __('Join waitlist') }}</a>
                            @endif
                        @endguest
                    @elseif ($finished)
                        <p class="t-subhead mt-2 text-text-2">{{ $t['status'] === 'cancelled' ? __('This tournament was cancelled.') : __('This tournament has finished.') }}</p>
                        @if ($hasFixtures)
                            <a href="{{ route('tournaments.fixtures', $t['slug']) }}" class="btn btn-secondary btn-block mt-4">{{ __('See results') }}</a>
                        @endif
                    @else
                        <p class="t-subhead mt-2 text-text-2">
                            {{ $opensAt && $opensAt->isFuture() ? __('Opens :date', ['date' => SiteFormat::dateTime($t['registration_opens_at'], $tz)]) : __("Registration isn't open") }}
                        </p>
                    @endif

                    @if ($fee['is_paid'] && ! $finished)
                        <p class="t-footnote mt-4 flex gap-2 text-text-2"><x-site.icon name="info" class="mt-0.5 size-4 shrink-0" />{{ __('Entry fees are paid in person at the venue to authorized staff. There is no online payment.') }}</p>
                    @endif

                </section>

                @include('site.tournaments.partials.partners')
            </aside>

            <div class="min-w-0 space-y-10 lg:order-1">
                @if ($t['description'] || $t['eligibility_notes'])
                    <section aria-labelledby="about">
                        <h2 id="about" class="t-title2 mb-3">{{ __('About') }}</h2>
                        @if ($t['description'])<div class="prose-rivalo whitespace-pre-line">{{ $t['description'] }}</div>@endif
                        @if ($t['eligibility_notes'])
                            <h3 class="t-headline mb-2 mt-6">{{ __('Eligibility') }}</h3>
                            <div class="prose-rivalo whitespace-pre-line">{{ $t['eligibility_notes'] }}</div>
                        @endif
                    </section>
                @endif

                @if ($schedule)
                    <section aria-labelledby="schedule">
                        <h2 id="schedule" class="t-title2 mb-3">{{ __('Schedule') }}</h2>
                        <dl class="group-list">
                            @foreach ($schedule as [$label, $iso])
                                <div class="list-row justify-between gap-4">
                                    <dt class="text-text-2">{{ $label }}</dt>
                                    <dd class="text-end font-semibold">{{ SiteFormat::dateTime($iso, $tz) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($t['venue_name'] || $t['venue_address'] || $t['city'] || $t['online_region'])
                    <section aria-labelledby="venue">
                        <h2 id="venue" class="t-title2 mb-3">{{ $t['online_region'] && ! $t['venue_name'] ? __('Online region') : __('Venue') }}</h2>
                        <div class="card flex items-start gap-4 rounded-[14px] p-4">
                            <span class="icon-tile tile-red size-10 rounded-[10px]">
                                <x-site.icon :name="$t['online_region'] && ! $t['venue_name'] ? 'globe' : 'map-pin'" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                @if (! empty($t['venue']))
                                    <a href="{{ route('venues.show', $t['venue']['slug']) }}" class="t-headline inline-flex items-center gap-1 hover:underline">{{ $t['venue_name'] ?: $t['venue']['name'] }}<x-site.icon name="chevron-right" class="size-4 text-text-3 flip-rtl" /></a>
                                @else
                                    <p class="t-headline">{{ $t['venue_name'] ?: ($t['city'] ?: $t['online_region']) }}</p>
                                @endif
                                @if ($t['venue_address'])<p class="t-subhead mt-1 whitespace-pre-line text-text-2">{{ $t['venue_address'] }}</p>@endif
                                @if ($t['city'] && $t['venue_name'])<p class="t-subhead text-text-2">{{ $t['city'] }}</p>@endif
                                @if ($t['online_region'] && $t['venue_name'])<p class="t-subhead text-text-2">{{ __('Online region') }}: {{ $t['online_region'] }}</p>@endif
                                @if ($mapsQuery && $t['venue_name'])
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapsQuery) }}" target="_blank" rel="noopener noreferrer"
                                       class="mt-2 inline-flex min-h-11 items-center gap-1.5 text-[15px] font-semibold text-tint hover:underline">
                                        {{ __('Open in Maps') }}<x-site.icon name="external" class="size-4" />
                                    </a>
                                @endif
                            </div>
                        </div>
                        @if ($t['lobby_details'])
                            <div class="card mt-3 p-4">
                                <h3 class="t-headline">{{ __('Lobby details') }}</h3>
                                <p class="t-subhead mt-1 whitespace-pre-line text-text-2">{{ $t['lobby_details'] }}</p>
                            </div>
                        @endif
                    </section>
                @endif

                @if (count($t['prizes']) || $t['prize_rules'])
                    <section aria-labelledby="prizes">
                        <h2 id="prizes" class="t-title2 mb-3">{{ __('Prizes') }}</h2>
                        @if (count($t['prizes']))
                            <ol class="group-list">
                                @foreach ($t['prizes'] as $prize)
                                    @php $label = SiteFormat::prizeLabel($prize['label']); @endphp
                                    <li class="list-row gap-4">
                                        <span @class(['inline-flex size-10 shrink-0 items-center justify-center rounded-full font-bold',
                                            'bg-gold/15 text-gold' => $prize['place'] === 1, 'bg-silver/15 text-silver' => $prize['place'] === 2,
                                            'bg-bronze/15 text-bronze' => $prize['place'] === 3, 'bg-fill text-text-2' => $prize['place'] > 3])
                                              aria-label="{{ __('Place :place', ['place' => $prize['place']]) }}">{{ $prize['place'] }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold">{{ $prize['title'] ?: __('Place :place', ['place' => $prize['place']]) }}</p>
                                            @if ($prize['in_kind'])<p class="t-footnote text-text-2">{{ $prize['in_kind'] }}</p>@endif
                                        </div>
                                        <div class="text-end">
                                            <p class="font-bold">{{ $prize['amount_formatted'] ?? ($prize['in_kind'] ? '' : __('To be announced')) }}</p>
                                            <x-site.pill :tone="$label['tone']" class="mt-1">{{ $label['label'] }}</x-site.pill>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="t-footnote mt-2 text-text-3">{{ __('Estimated amounts can change. Guaranteed prizes are backed by sponsor money already received.') }}</p>
                        @endif
                        @if ($t['prize_rules'])
                            <h3 class="t-headline mb-2 mt-6">{{ __('Prizes and deductions') }}</h3>
                            <div class="prose-rivalo whitespace-pre-line">{{ $t['prize_rules'] }}</div>
                        @endif
                    </section>
                @endif

                @if (count($t['sponsors']))
                    <section aria-labelledby="sponsors">
                        <h2 id="sponsors" class="t-title2 mb-3">{{ __('Sponsors') }}</h2>
                        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($t['sponsors'] as $sponsor)
                                <li>
                                    @php $tag = $sponsor['website_url'] ? 'a' : 'div'; @endphp
                                    <{{ $tag }} @if ($sponsor['website_url']) href="{{ $sponsor['website_url'] }}" target="_blank" rel="sponsored noopener noreferrer" @endif
                                        class="card {{ $sponsor['website_url'] ? 'card-link' : '' }} flex h-full flex-col items-center gap-3 p-4 text-center">
                                        @if ($sponsor['logo_url'])
                                            <img src="{{ $sponsor['logo_url'] }}" alt="" loading="lazy" class="h-12 w-auto max-w-full object-contain">
                                        @else
                                            <span class="inline-flex size-12 items-center justify-center rounded-full bg-fill text-lg font-bold text-text-2">{{ preg_match('/[\p{L}\p{N}]/u', $sponsor['name'], $initial) ? mb_strtoupper($initial[0]) : '·' }}</span>
                                        @endif
                                        <span class="t-subhead font-semibold">{{ $sponsor['name'] }}</span>
                                        @if ($sponsor['is_sample_data'])<span class="pill pill-warning">{{ __('Sample') }}</span>@endif
                                    </{{ $tag }}>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="rules">
                    <h2 id="rules" class="t-title2 mb-3">{{ __('Rules') }}</h2>
                    <ul class="group-list">
                        <li class="list-row items-start gap-3"><x-site.icon name="bracket" class="mt-0.5 size-5 shrink-0 text-text-2" />{{ SiteFormat::format($t['format']) }} · {{ SiteFormat::registrationType($t['registration_type']) }}</li>
                        @if ($t['registration_type'] === 'team')
                            <li class="list-row items-start gap-3"><x-site.icon name="users" class="mt-0.5 size-5 shrink-0 text-text-2" />{{ __(':min–:max players, up to :subs substitutes', ['min' => $t['roster']['min'], 'max' => $t['roster']['max'], 'subs' => $t['roster']['substitutes_max'] ?? 0]) }}</li>
                        @endif
                        <li class="list-row items-start gap-3"><x-site.icon name="rankings" class="mt-0.5 size-5 shrink-0 text-text-2" />{{ $t['ranking_eligible'] ? __('Counts toward rankings once points rules are published') : __('Does not count toward rankings') }}</li>
                        @if ($t['season'])
                            <li class="list-row items-start gap-3"><x-site.icon name="calendar" class="mt-0.5 size-5 shrink-0 text-text-2" />{{ __('Season') }}: {{ $t['season']['name'] }}</li>
                        @endif
                    </ul>
                    @if ($t['rules'])
                        <div class="prose-rivalo mt-4 whitespace-pre-line">{{ $t['rules'] }}</div>
                    @endif
                    @if ($t['third_place_notes'])
                        <p class="t-subhead mt-3 whitespace-pre-line text-text-2">{{ $t['third_place_notes'] }}</p>
                    @endif
                    @if ($t['rules_locked'])
                        <p class="t-footnote mt-3 flex gap-2 text-text-2"><x-site.icon name="lock" class="mt-0.5 size-4 shrink-0" />{{ __('These rules are locked. Any correction is published with a reason.') }}</p>
                    @endif
                </section>

                <section id="entrants" aria-label="{{ __('Entrants') }}">
                    <x-site.section-header :title="__('Entrants')" :subtitle="__(':reserved of :max places taken', ['reserved' => $cap['reserved'], 'max' => $cap['max_entrants']])" />
                    @if ($reserved || $waitlist)
                        @if ($reserved)
                            <ol class="card grid divide-y divide-separator rounded-[14px] sm:grid-cols-2 sm:divide-y-0">
                                @foreach ($reserved as $i => $e)
                                    <li class="flex min-h-12 items-center gap-3 px-4 py-2 sm:border-b sm:border-separator">
                                        <span class="w-6 text-end text-[13px] font-semibold text-text-3">{{ $i + 1 }}</span>
                                        <span class="truncate font-medium">{{ $e['name'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        @if ($waitlist)
                            <h3 class="t-headline mb-2 mt-6">{{ __('Waitlist') }}</h3>
                            <ol class="group-list">
                                @foreach ($waitlist as $e)
                                    <li class="list-row min-h-12 py-2">
                                        <span class="w-6 text-end text-[13px] font-semibold text-text-3">#{{ $e['waitlist_position'] }}</span>
                                        <span class="truncate font-medium">{{ $e['name'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    @else
                        <p class="card t-subhead p-4 text-text-2">{{ $t['registration_is_open'] ? __('No one has registered yet. Be the first.') : __('No entrants yet.') }}</p>
                    @endif
                </section>
            </div>
        </div>

        @if ($cta)
            <div class="h-24 lg:hidden" aria-hidden="true"></div>
            <div class="frosted hairline-t fixed inset-x-0 bottom-[calc(50px+env(safe-area-inset-bottom))] z-30 md:bottom-0 md:pb-[env(safe-area-inset-bottom)] lg:hidden">
                <div class="page flex items-center gap-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="t-headline truncate">{{ $cta['title'] }}</p>
                        @if ($cta['sub'])<p class="t-footnote truncate text-text-2">{{ $cta['sub'] }}</p>@endif
                    </div>
                    <a href="{{ $cta['href'] }}" class="btn btn-primary btn-pill min-h-12 shrink-0 px-7">{{ $cta['label'] }}</a>
                </div>
            </div>
        @endif
    </div>
</x-site.layout>
