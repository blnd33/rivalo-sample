@php
    use App\Support\SiteFormat;
    $tz = $tournament->timezone;
    $checkedIn = $entry->checked_in_at !== null;
    $unpaid = $entry->payment_status->value === 'unpaid';
@endphp
<x-site.layout :title="__('Check-in code')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-md space-y-6 fade-up">
            <a href="{{ route('me.tournaments') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('My tournaments') }}
            </a>

            <section class="card overflow-hidden text-center">
                <div class="space-y-1 px-6 pt-6">
                    <p class="t-footnote uppercase tracking-wide text-text-3">{{ __('Check-in code') }}</p>
                    <h1 class="t-title2 break-words">{{ $tournament->name }}</h1>
                    <p class="t-subhead text-text-2">{{ SiteFormat::dateTime($tournament->starts_at?->toIso8601String(), $tz) }}</p>
                    @if ($tournament->venue_name)<p class="t-subhead text-text-2">{{ $tournament->venue_name }}</p>@endif
                </div>

                <div class="px-6 py-6">
                    @if ($checkedIn)
                        <div class="mx-auto flex max-w-xs flex-col items-center gap-3 rounded-[16px] bg-fill px-6 py-10">
                            <x-site.icon name="check-circle" class="size-12 text-success" />
                            <p class="t-title3">{{ __('You are checked in') }}</p>
                            <p class="t-footnote text-text-2">{{ SiteFormat::dateTime($entry->checked_in_at->toIso8601String(), $tz) }}</p>
                        </div>
                    @elseif ($code)
                        @if ($qr)
                            <div class="mx-auto w-full max-w-[18rem] rounded-[16px] bg-white p-3 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full" role="img" aria-label="{{ __('QR code for check-in') }}">
                                {!! $qr !!}
                            </div>
                        @endif
                        <p class="t-footnote mt-4 text-text-3">{{ __('Or give staff this code') }}</p>
                        <p class="mt-1 select-all font-mono text-lg font-semibold tracking-wider" dir="ltr">{{ $code }}</p>
                    @else
                        <x-site.alert tone="info" class="text-start">{{ $entry->registration_status->value === 'waitlisted'
                            ? __('You are on the waitlist. Your check-in code appears here once you have a place.')
                            : __('This registration can no longer check in.') }}</x-site.alert>
                    @endif
                </div>

                <dl class="grid grid-cols-2 gap-px border-t border-separator bg-line text-start">
                    <div class="bg-surface px-5 py-3">
                        <dt class="t-footnote text-text-3">{{ __('Player') }}</dt>
                        <dd class="break-words font-semibold"><bdi>{{ $member->display_name_snapshot ?: '@'.$member->username_snapshot }}</bdi></dd>
                    </div>
                    <div class="bg-surface px-5 py-3">
                        <dt class="t-footnote text-text-3">{{ $entry->team ? __('Team') : __('Entry') }}</dt>
                        <dd class="break-words font-semibold">{{ $entry->team?->name ?? $entry->display_name }}</dd>
                    </div>
                    @if ($tournament->check_in_closes_at)
                        <div class="col-span-2 bg-surface px-5 py-3">
                            <dt class="t-footnote text-text-3">{{ __('Check-in closes') }}</dt>
                            <dd class="font-semibold">{{ SiteFormat::dateTime($tournament->check_in_closes_at->toIso8601String(), $tz) }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($code && ! $checkedIn)
                <ul class="t-subhead space-y-2 text-text-2">
                    <li class="flex gap-2"><x-site.icon name="info" class="mt-0.5 size-4 shrink-0" />{{ __('Show this code to staff at the venue. Turn your screen brightness up.') }}</li>
                    @if ($unpaid && $tournament->isPaidEntry())
                        <li class="flex gap-2"><x-site.icon name="info" class="mt-0.5 size-4 shrink-0" />{{ __('Pay :fee in person when you check in.', ['fee' => \App\Support\Money::format($tournament->entry_fee_minor, $tournament->currency)]) }}</li>
                    @endif
                    <li class="flex gap-2"><x-site.icon name="lock" class="mt-0.5 size-4 shrink-0" />{{ __('This code is yours. Do not share it.') }}</li>
                </ul>
            @endif

            <a href="{{ route('tournaments.show', $tournament->slug) }}" class="btn btn-secondary btn-block">{{ __('Tournament details') }}</a>
        </div>
    </div>
</x-site.layout>
