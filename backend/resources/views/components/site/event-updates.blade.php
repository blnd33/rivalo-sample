@props(['t'])
{{-- Messages tournament staff sent to players and chose to show publicly (newest first). --}}
@if (! empty($t['updates']))
    <section {{ $attributes->merge(['class' => 'card border-l-4 border-l-tint p-4 sm:p-5']) }} aria-labelledby="updates-{{ $t['id'] }}">
        <h2 id="updates-{{ $t['id'] }}" class="t-headline flex items-center gap-2"><x-site.icon name="bell" class="size-5 text-tint" />{{ __('Updates from the venue') }}</h2>
        <ul class="mt-3 space-y-3">
            @foreach ($t['updates'] as $u)
                @php $at = \Illuminate\Support\Carbon::parse($u['sent_at'])->timezone($t['timezone'] ?: config('app.timezone')); @endphp
                <li @class(['border-t border-separator pt-3' => ! $loop->first])>
                    <p class="text-[17px] leading-snug">{{ $u['body'] }}</p>
                    <p class="t-footnote mt-1 text-text-3"><time datetime="{{ $u['sent_at'] }}">{{ $at->translatedFormat('H:i') }} · {{ $at->locale(app()->getLocale())->diffForHumans() }}</time></p>
                </li>
            @endforeach
        </ul>
    </section>
@endif
