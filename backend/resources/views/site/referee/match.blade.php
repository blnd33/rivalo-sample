{{-- Courtside score entry for one match: big steppers, outcome, winner, then save (and approve). --}}
@php
    $names = $r['names'];
    $outcomes = ['normal', 'walkover', 'forfeit', 'no_show', 'disqualification'];
@endphp
<x-site.layout :title="__('Score').' · '.$names[0].' '.__('vs').' '.$names[1]" noindex :back="route('referee', ['tournament' => $m->tournament->slug])">
    <div class="page max-w-xl py-6 sm:py-10">
        <p class="t-footnote text-text-3">{{ $m->tournament->name }} · {{ $r['label'] }}@if ($r['court']) · {{ $r['court'] }}@endif @if ($r['time']) · {{ $r['time'] }}@endif</p>
        <h1 class="t-title1 mt-1">{{ $names[0] }} <span class="text-text-3">{{ __('vs') }}</span> {{ $names[1] }}</h1>

        @error('score')<x-site.alert tone="error" class="mt-4">{{ $message }}</x-site.alert>@enderror

        @if ($m->status === \App\Enums\MatchStatus::Completed)
            <x-site.alert tone="success" class="mt-4">{{ __('This match has an approved result: :score. Corrections are made in the admin panel.', ['score' => $r['score']]) }}</x-site.alert>
        @elseif ($m->status !== \App\Enums\MatchStatus::Ready)
            <x-site.alert tone="info" class="mt-4">{{ __('Both opponents must be known before a result can be entered.') }}</x-site.alert>
        @else
            @if ($pending)
                <section class="card mt-6 p-5" aria-labelledby="pending">
                    <h2 id="pending" class="t-headline">{{ $pending->submitted_as === 'participant' ? __('Sent by a player') : __('Waiting for approval') }}</h2>
                    <p class="mt-2 text-[34px] font-bold tabular-nums">{{ $r['pending'] }}</p>
                    @if ($pending->note)<p class="t-subhead mt-1 text-text-2">“{{ $pending->note }}”</p>@endif
                    @if ($canApprove)
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <form method="POST" action="{{ route('referee.approve', $pending) }}">
                                @csrf
                                <button class="btn btn-primary btn-block">{{ __('Approve') }}</button>
                            </form>
                            <details class="group">
                                <summary class="btn btn-secondary btn-block list-none [&::-webkit-details-marker]:hidden">{{ __('Reject') }}</summary>
                                <form method="POST" action="{{ route('referee.reject', $pending) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <label for="f-reject" class="field-label">{{ __('Why? The players see this.') }}</label>
                                    <textarea id="f-reject" name="note" rows="2" minlength="3" maxlength="500" required class="field-input"></textarea>
                                    <button class="btn btn-danger btn-block">{{ __('Reject result') }}</button>
                                </form>
                            </details>
                        </div>
                    @endif
                    <p class="t-footnote mt-3 text-text-3">{{ __('Or enter the correct score below.') }}</p>
                </section>
            @endif

            <form method="POST" action="{{ route('referee.score', $m) }}" class="mt-6 space-y-6">
                @csrf
                <fieldset>
                    <legend class="sr-only">{{ __('Score') }}</legend>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([1, 2] as $slot)
                            <div class="card flex flex-col items-center gap-3 p-4" data-stepper>
                                <label for="s-slot{{ $slot }}" class="t-subhead w-full truncate text-center font-semibold">{{ $names[$slot - 1] }}</label>
                                <input id="s-slot{{ $slot }}" name="slot{{ $slot }}" type="number" inputmode="numeric" min="0" max="999"
                                       value="{{ old('slot'.$slot, 0) }}" class="w-full bg-transparent text-center text-[64px] leading-none font-bold tabular-nums outline-none">
                                <div class="grid w-full grid-cols-2 gap-2">
                                    <button type="button" class="btn btn-secondary h-14 text-[28px]" data-step="-1" aria-label="{{ __('One less for :name', ['name' => $names[$slot - 1]]) }}">−</button>
                                    <button type="button" class="btn btn-primary h-14 text-[28px]" data-step="1" aria-label="{{ __('One more for :name', ['name' => $names[$slot - 1]]) }}">+</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <details class="card p-4" @if ($usesSets || old('sets')) open @endif>
                    <summary class="t-subhead cursor-pointer font-semibold">{{ __('Score by sets') }}</summary>
                    <p class="field-hint">{{ __('Fill in the sets played. When sets are filled in, they replace the score above.') }}</p>
                    <div class="mt-3 space-y-2">
                        @for ($i = 0; $i < 5; $i++)
                            <div class="grid grid-cols-[auto_1fr_1fr] items-center gap-3">
                                <span class="t-footnote w-12 text-text-3">{{ __('Set :n', ['n' => $i + 1]) }}</span>
                                @foreach ([0, 1] as $side)
                                    <input name="sets[{{ $i }}][{{ $side }}]" type="number" inputmode="numeric" min="0" max="999" value="{{ old('sets.'.$i.'.'.$side) }}"
                                           aria-label="{{ __('Set :n', ['n' => $i + 1]) }}, {{ $names[$side] }}" class="field-input text-center">
                                @endforeach
                            </div>
                        @endfor
                    </div>
                </details>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="s-outcome" class="field-label">{{ __('How did the match end?') }}</label>
                        <select id="s-outcome" name="outcome" class="field-input">
                            @foreach ($outcomes as $o)
                                <option value="{{ $o }}" @selected(old('outcome', 'normal') === $o)>{{ \App\Support\SiteFormat::outcome($o) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="s-winner" class="field-label">{{ __('Winner') }}</label>
                        <select id="s-winner" name="winner_slot" class="field-input">
                            <option value="">{{ __('From the score') }}</option>
                            @foreach ([1, 2] as $slot)
                                <option value="{{ $slot }}" @selected((string) old('winner_slot') === (string) $slot)>{{ $names[$slot - 1] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="field-hint -mt-3">{{ __('Choose the winner for a walkover, forfeit, no-show or disqualification, or when a knockout match ends level (for example on penalties).') }}</p>

                <div class="field">
                    <label for="s-note" class="field-label">{{ __('Note') }} <span class="font-normal text-text-3">({{ __('optional') }})</span></label>
                    <input id="s-note" name="note" maxlength="500" value="{{ old('note') }}" class="field-input">
                </div>

                <button class="btn btn-primary btn-block h-14 text-[17px]">{{ $canApprove ? __('Save and approve') : __('Save result') }}</button>
                @unless ($canApprove)
                    <p class="t-footnote text-center text-text-3">{{ __('You organize this tournament but are not its referee, so a referee approves this result.') }}</p>
                @endunless
            </form>
        @endif
    </div>
</x-site.layout>
