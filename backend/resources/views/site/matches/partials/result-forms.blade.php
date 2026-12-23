{{-- Result photos already sent (private: only the players in this match and the referees see them),
     the "Send the result" form and the "Dispute" form. Needs $m (match JSON), $names and $t. --}}
@php
    $photos = $m['photos'] ?? null;
    $usesSets = ($t['sport']['icon'] ?? null) === 'padel' || ! empty(array_filter(old('sets', []), fn ($s) => array_filter((array) $s, fn ($v) => $v !== null && $v !== '')));
    $photoHint = __('Up to :count photos of the scoreboard or score sheet. Only the players in this match and the referees see them.', ['count' => \App\Services\EvidenceService::MAX_PHOTOS]);
@endphp

@foreach (['pending' => __('Photos sent with the result'), 'result' => __('Result photos')] as $key => $label)
    @if (! empty($photos[$key]))
        <section class="mt-4" aria-label="{{ $label }}">
            <p class="t-footnote mb-2 text-text-3">{{ $label }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($photos[$key] as $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="block size-24 overflow-hidden rounded-[12px] border border-separator">
                        <img src="{{ $url }}" alt="{{ __('Result photo :n', ['n' => $loop->iteration]) }}" loading="lazy" class="size-full object-cover">
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endforeach

@if ($m['can_submit'])
    <details id="result" class="card group mt-6 scroll-mt-24 p-5" @if (! $m['pending_submission'] || $errors->has('result') || $errors->has('photos') || $errors->has('photos.*') || old('outcome')) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
            <span class="t-title3">{{ $m['pending_submission'] ? __('Send a corrected result') : __('Send the result') }}</span>
            <x-site.icon name="chevron-down" class="size-5 text-text-2 transition-transform group-open:rotate-180" />
        </summary>

        <form method="POST" action="{{ route('matches.result', $m['id']) }}" enctype="multipart/form-data" class="mt-4 space-y-5">
            @csrf
            @error('result')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror

            <div class="field">
                <label for="f-outcome" class="field-label">{{ __('How did the match end?') }}</label>
                <select id="f-outcome" name="outcome" class="field-input">
                    @foreach (['normal', 'walkover', 'forfeit', 'no_show'] as $o)
                        <option value="{{ $o }}" @selected(old('outcome', 'normal') === $o)>{{ \App\Support\SiteFormat::outcome($o) }}</option>
                    @endforeach
                </select>
            </div>

            <fieldset>
                <legend class="field-label">{{ __('Score') }}</legend>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    @foreach ([1, 2] as $slot)
                        <div class="field">
                            <label for="f-slot{{ $slot }}" class="field-hint !mt-0 truncate">{{ $names[$slot - 1] }}</label>
                            <input id="f-slot{{ $slot }}" name="slot{{ $slot }}" type="number" inputmode="numeric" min="0" max="999" value="{{ old('slot'.$slot) }}" class="field-input">
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <details class="group/sets" @if ($usesSets) open @endif>
                <summary class="t-subhead cursor-pointer font-semibold text-text-2">{{ __('Score by sets') }}</summary>
                <p class="field-hint">{{ __('Fill in the sets played. When sets are filled in, they replace the score above.') }}</p>
                <div class="mt-2 space-y-2">
                    @for ($i = 0; $i < 5; $i++)
                        <div class="grid grid-cols-[auto_1fr_1fr] items-center gap-3">
                            <span class="t-footnote w-12 text-text-3">{{ __('Set :n', ['n' => $i + 1]) }}</span>
                            @foreach ([0, 1] as $side)
                                <input name="sets[{{ $i }}][{{ $side }}]" type="number" inputmode="numeric" min="0" max="999" value="{{ old('sets.'.$i.'.'.$side) }}"
                                       aria-label="{{ __('Set :n', ['n' => $i + 1]) }}, {{ $names[$side] }}" class="field-input">
                            @endforeach
                        </div>
                    @endfor
                </div>
            </details>

            <div class="field">
                <label for="f-winner" class="field-label">{{ __('Winner') }}</label>
                <select id="f-winner" name="winner_slot" class="field-input" aria-describedby="f-winner-hint">
                    <option value="">{{ __('From the score') }}</option>
                    @foreach ([1, 2] as $slot)
                        <option value="{{ $slot }}" @selected((string) old('winner_slot') === (string) $slot)>{{ $names[$slot - 1] }}</option>
                    @endforeach
                </select>
                <p id="f-winner-hint" class="field-hint">{{ __('Choose the winner for a walkover, forfeit or no-show, or when a knockout match ends level (for example on penalties).') }}</p>
            </div>

            <div class="field">
                <label for="f-note" class="field-label">{{ __('Note for the referee') }} <span class="font-normal text-text-3">({{ __('optional') }})</span></label>
                <textarea id="f-note" name="note" rows="2" maxlength="500" class="field-input">{{ old('note') }}</textarea>
            </div>

            @include('site.matches.partials.photo-input', ['id' => 'f-photos', 'hint' => $photoHint])

            <p class="t-footnote text-text-3">{{ __('A referee checks every result before it counts.') }}</p>
            <button class="btn btn-primary btn-block">{{ __('Send result') }}</button>
        </form>
    </details>
@endif

@if ($m['can_dispute'])
    <details id="dispute" class="card group mt-6 scroll-mt-24 p-5" @if ($errors->has('dispute') || $errors->has('reason')) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
            <span class="t-title3">{{ __('Is this result wrong?') }}</span>
            <x-site.icon name="chevron-down" class="size-5 text-text-2 transition-transform group-open:rotate-180" />
        </summary>
        <form method="POST" action="{{ route('matches.dispute', $m['id']) }}" enctype="multipart/form-data" class="mt-4 space-y-5">
            @csrf
            @error('dispute')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror
            <p class="t-subhead text-text-2">{{ trans_choice('{1} You can dispute it within 1 hour of approval.|[2,*] You can dispute it within :count hours of approval.', $m['dispute_window_hours'] ?? 48, ['count' => $m['dispute_window_hours'] ?? 48]) }}</p>
            <div class="field">
                <label for="f-reason" class="field-label">{{ __('What is wrong?') }}</label>
                <textarea id="f-reason" name="reason" rows="3" minlength="5" maxlength="1000" required class="field-input" @error('reason') aria-invalid="true" @enderror>{{ old('reason') }}</textarea>
                @error('reason')<p class="field-error"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>@enderror
            </div>
            @include('site.matches.partials.photo-input', ['id' => 'f-dispute-photos', 'hint' => $photoHint])
            <button class="btn btn-secondary btn-block">{{ __('Send dispute') }}</button>
        </form>
    </details>
@endif
