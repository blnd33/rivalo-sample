@php
    use App\Support\SiteFormat;

    $user = auth()->user();
    $cap = $t['capacity'];
    $full = $cap['places_left'] <= 0;
    $isTeam = $t['registration_type'] !== 'individual';
    $roster = $t['roster'];
    $subsMax = (int) ($roster['substitutes_max'] ?? 0);
    $playersHint = $roster['min'] === $roster['max']
        ? __('Choose :count players', ['count' => $roster['max']])
        : __('Choose :min–:max players', ['min' => $roster['min'], 'max' => $roster['max']]);
    // Starting choice per member: everyone plays when the team fits the roster; otherwise only the captain.
    $default = fn ($m) => $members->count() <= $roster['max'] || $m->user_id === $team?->captain_id ? 'player' : 'none';
@endphp
<x-site.layout :title="__('Register').' · '.$t['name']" :noindex="true">
    <div class="page max-w-2xl py-6 sm:py-10">
        <a href="{{ route('tournaments.show', $t['slug']) }}" class="t-subhead -ms-2 mb-3 inline-flex min-h-11 items-center gap-1 rounded-full px-2 font-semibold text-text-2 hover:text-text">
            <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ $t['name'] }}
        </a>
        <h1 class="t-title1">{{ __('Register') }}</h1>
        <p class="t-subhead mt-2 text-text-2">
            {{ $t['discipline']['name'] }} · {{ SiteFormat::dateTime($t['starts_at'], $t['timezone']) ?? __('To be announced') }}
            · {{ $full ? __('Full. New registrations join the waitlist.') : SiteFormat::placesLeft($cap['places_left']) }}
        </p>

        @error('registration')
            <x-site.alert tone="error" class="mt-6" role="alert">{{ $message }}</x-site.alert>
        @enderror

        @if ($t['entry_fee']['is_paid'])
            <x-site.alert tone="info" class="mt-6">{{ __(':fee · paid in person', ['fee' => $t['entry_fee']['formatted']]) }}. {{ __('Entry fees are paid in person at the venue to authorized staff. There is no online payment.') }}</x-site.alert>
        @endif

        @if (! $isTeam)
            <form method="POST" action="{{ route('tournaments.register', $t['slug']) }}" class="mt-6">
                @csrf
                <div class="card flex items-center gap-4 p-5">
                    <x-site.avatar :user="$user" :size="56" />
                    <div class="min-w-0">
                        <p class="t-headline truncate">{{ $user->publicName() }}</p>
                        <p class="t-subhead mt-1 text-text-2">{{ __("You're registering as an individual for :tournament.", ['tournament' => $t['name']]) }}</p>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-6">{{ $full ? __('Join waitlist') : __('Confirm registration') }}</button>
            </form>
        @elseif ($teams->isEmpty())
            <x-site.empty-state icon="users" class="mt-6" :title="__('No eligible team')" :body="__('You need to captain a :sport team to register. Pairs register as two-player teams.', ['sport' => $t['sport']['name']])">
                <p class="t-footnote text-text-2">{{ __('Creating teams on the website is coming next. Until then, create your team in the RIVALO app.') }}</p>
            </x-site.empty-state>
        @elseif (! $team)
            {{-- Step 1 (several teams): choose one. A plain GET form, so it works without JavaScript. --}}
            <form method="GET" action="{{ route('tournaments.register', $t['slug']) }}" class="mt-6">
                <fieldset>
                    <legend class="t-title3 mb-3">{{ __('Choose your team') }}</legend>
                    <div class="card divide-y divide-line">
                        @foreach ($teams as $option)
                            <label class="flex min-h-14 cursor-pointer items-center gap-3 px-4 py-3 has-[:checked]:bg-accent/10">
                                <input type="radio" name="team" value="{{ $option->slug }}" required class="size-5 accent-[var(--color-accent)]">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $option->name }}</span>
                                    <span class="t-footnote text-text-2">{{ __('Members: :count', ['count' => $option->activeMemberships->count()]) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button type="submit" class="btn btn-primary btn-block mt-6">{{ __('Continue') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('tournaments.register', $t['slug']) }}" class="mt-6">
                @csrf
                <input type="hidden" name="team" value="{{ $team->slug }}">

                <div class="card flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="t-footnote text-text-3">{{ __('Team') }}</p>
                        <p class="t-headline truncate">{{ $team->name }}</p>
                    </div>
                    @if ($teams->count() > 1)
                        <a href="{{ route('tournaments.register', $t['slug']) }}" class="btn btn-ghost btn-compact">{{ __('Change') }}</a>
                    @endif
                </div>

                @if ($members->count() < $roster['min'])
                    <x-site.alert tone="warning" class="mt-4">{{ __('Your team needs at least :min accepted members to register. Invite more players first.', ['min' => $roster['min']]) }}</x-site.alert>
                @endif

                <fieldset class="mt-6">
                    <legend class="t-title3">{{ __('Players') }}</legend>
                    <p class="t-subhead mb-3 mt-1 text-text-2">
                        {{ $playersHint }}@if ($subsMax > 0) · {{ __('Substitutes (up to :count)', ['count' => $subsMax]) }}@endif
                    </p>
                    <ul class="card divide-y divide-line">
                        @foreach ($members as $m)
                            @php $choice = old('roster.'.$m->user_id, $default($m)); @endphp
                            <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                                <x-site.avatar :user="$m->user" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $m->user->publicName() }}</p>
                                    <p class="t-footnote truncate text-text-2">{{ '@'.$m->user->username }}@if ($m->user_id === $team->captain_id) · {{ __('Captain') }}@endif</p>
                                </div>
                                <div class="flex gap-1.5" role="radiogroup" aria-label="{{ $m->user->publicName() }}">
                                    @foreach (array_filter(['player' => __('Plays'), 'substitute' => $subsMax > 0 ? __('Sub') : null, 'none' => __('Out')]) as $value => $label)
                                        <label class="chip cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent has-[:checked]:text-on-accent has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent">
                                            <input type="radio" class="sr-only" name="roster[{{ $m->user_id }}]" value="{{ $value }}" @checked($choice === $value)>{{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="t-footnote mt-2 text-text-3">{{ __('Only members who accepted your invitation can be selected.') }}</p>
                </fieldset>

                <button type="submit" class="btn btn-primary btn-block mt-6">{{ $full ? __('Join waitlist') : __('Confirm registration') }}</button>
            </form>
        @endif
    </div>
</x-site.layout>
