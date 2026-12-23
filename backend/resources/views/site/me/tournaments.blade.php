@php
    use App\Support\SiteFormat;
    $pastLabel = function ($e) {
        return match ($e->registration_status->value) {
            'cancelled' => ['tone' => 'neutral', 'label' => __('Cancelled')],
            'withdrawn' => ['tone' => 'neutral', 'label' => __('Withdrawn')],
            'rejected' => ['tone' => 'error', 'label' => __('Not accepted')],
            'no_show' => ['tone' => 'warning', 'label' => __('No-show')],
            default => SiteFormat::tournamentStatus($e->tournament->status->value),
        };
    };
@endphp
<x-site.layout :title="__('My tournaments')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-10 fade-up">
            <div>
                <a href="{{ route('me') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Profile') }}
                </a>
                <h1 class="t-large-title mt-2">{{ __('My tournaments') }}</h1>
            </div>

            <section aria-labelledby="upcoming-title" class="space-y-3">
                <h2 id="upcoming-title" class="t-title2">{{ __('Coming up') }}</h2>
                @forelse ($upcoming as $e)
                    @php
                        $t = $e->tournament;
                        $mine = SiteFormat::entryStatus($e->registration_status->value, $e->waitlist_position);
                        $isMember = $e->activeMembers->contains('user_id', $userId);
                    @endphp
                    <article class="card overflow-hidden">
                        <a href="{{ route('tournaments.show', $t->slug) }}" class="flex items-center gap-4 p-4 hover:bg-white/5">
                            @if ($t->coverUrl())
                                <img src="{{ $t->coverUrl() }}" alt="" width="64" height="64" class="size-16 shrink-0 rounded-[12px] object-cover">
                            @else
                                <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-[12px] bg-fill text-text-2" aria-hidden="true"><x-site.icon name="trophy" class="size-7" /></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="t-headline truncate">{{ $t->name }}</p>
                                <p class="t-footnote truncate text-text-2">{{ SiteFormat::dateTime($t->starts_at?->toIso8601String(), $t->timezone) }}@if ($t->venue_name) · {{ $t->venue_name }}@endif</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <x-site.pill :tone="$mine['tone']" :icon="$mine['icon']">{{ $mine['label'] }}</x-site.pill>
                                    @if ($e->checked_in_at)<x-site.pill tone="success" icon="check-circle">{{ __('Checked in') }}</x-site.pill>@endif
                                    @if ($e->team)<span class="pill pill-neutral">{{ $e->team->name }}</span>@endif
                                </div>
                            </div>
                            <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
                        </a>
                        @php $showTicket = $isMember && $e->registration_status->value === 'reserved' && ! $e->checked_in_at; @endphp
                        @if ($showTicket || $t->starts_at)
                            <div class="flex flex-wrap gap-2 border-t border-separator px-4 py-3">
                                @if ($showTicket)
                                    <a href="{{ route('me.ticket', $e->id) }}" class="btn btn-primary btn-compact"><x-site.icon name="check-circle" class="size-4" />{{ __('Check-in code') }}</a>
                                @endif
                                @if ($t->starts_at)
                                    <a href="{{ route('tournaments.calendar', $t->slug) }}" class="btn btn-secondary btn-compact" download><x-site.icon name="calendar" class="size-4" />{{ __('Add to calendar') }}</a>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <x-site.empty-state icon="trophy" :title="__('No tournaments coming up')" :body="__('Tournaments you register for appear here, with your check-in code.')">
                        <a href="{{ route('tournaments.index') }}" class="btn btn-primary btn-compact">{{ __('Find a tournament') }}</a>
                    </x-site.empty-state>
                @endforelse
            </section>

            @if ($past->isNotEmpty())
                <section aria-labelledby="past-title" class="space-y-3">
                    <h2 id="past-title" class="t-title2">{{ __('Past and cancelled') }}</h2>
                    <ul class="card divide-y divide-separator">
                        @foreach ($past as $e)
                            @php $t = $e->tournament; $s = $pastLabel($e); @endphp
                            <li>
                                <a href="{{ route('tournaments.show', $t->slug) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold">{{ $t->name }}</p>
                                        <p class="t-footnote truncate text-text-3">{{ SiteFormat::date($t->starts_at?->toIso8601String(), $t->timezone) }}@if ($e->team) · {{ $e->team->name }}@endif</p>
                                    </div>
                                    <x-site.pill :tone="$s['tone']" class="shrink-0">{{ $s['label'] }}</x-site.pill>
                                    <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-site.layout>
