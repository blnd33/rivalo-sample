{{-- Player of the tournament: the vote while it is open, the winner once it closes. Needs $mvp. --}}
@if ($mvp)
    <section id="mvp" class="card mt-6 scroll-mt-24 overflow-hidden" aria-labelledby="mvp-title">
        @if ($mvp['state'] === 'decided')
            @if ($mvp['winner'])
                <div class="flex items-center gap-4 bg-[radial-gradient(120%_120%_at_0%_0%,rgba(255,214,10,.18),transparent_60%)] p-5">
                    <x-site.avatar :url="$mvp['winner']['avatar_url']" :name="$mvp['winner']['name']" size="64" />
                    <div class="min-w-0 flex-1">
                        <p id="mvp-title" class="t-footnote flex items-center gap-1.5 font-semibold uppercase tracking-wide text-gold"><x-site.icon name="star" class="size-4" />{{ __('Player of the tournament') }}</p>
                        <a href="{{ route('profile.show', $mvp['winner']['username']) }}" class="t-title2 mt-0.5 block truncate hover:underline">{{ $mvp['winner']['name'] }}</a>
                        <p class="t-footnote text-text-3">{{ trans_choice('Chosen by the players · :count vote|Chosen by the players · :count votes', $mvp['winner']['votes'], ['count' => $mvp['winner']['votes']]) }}</p>
                    </div>
                </div>
            @endif
        @else
            <div class="p-5">
                <h2 id="mvp-title" class="t-title3 flex items-center gap-2"><x-site.icon name="star" class="size-5 text-gold" />{{ __('Player of the tournament') }}</h2>
                <p class="t-subhead mt-1 text-text-2">
                    {{ __('Everyone who played votes for the best player. Votes stay secret until voting closes on :date.', ['date' => \App\Support\SiteFormat::dateTime($mvp['closes_at'], $t['timezone'])]) }}
                </p>
                @error('mvp')<x-site.alert tone="error" class="mt-4">{{ $message }}</x-site.alert>@enderror

                @if ($mvp['can_vote'])
                    <form method="POST" action="{{ route('tournaments.mvp', $t['slug']) }}" class="mt-4 space-y-3">
                        @csrf
                        <fieldset>
                            <legend class="t-headline mb-2">{{ $mvp['my_vote'] ? __('Your vote (you can change it)') : __('Who was the best player?') }}</legend>
                            <div class="group-list">
                                @foreach ($mvp['candidates'] as $c)
                                    <label class="list-row cursor-pointer has-[:checked]:bg-accent/10">
                                        <input type="radio" name="candidate" value="{{ $c['user_id'] }}" required class="size-5 shrink-0 accent-[#FF453A]" @checked($mvp['my_vote'] === $c['user_id'])>
                                        <x-site.avatar :url="$c['avatar_url']" :name="$c['name']" size="36" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-semibold">{{ $c['name'] }}</span>
                                            @if ($c['entry'] !== $c['name'])<span class="t-footnote block truncate text-text-3">{{ $c['entry'] }}</span>@endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <button class="btn btn-primary btn-block">{{ $mvp['my_vote'] ? __('Change my vote') : __('Vote') }}</button>
                    </form>
                @else
                    <p class="t-footnote mt-3 text-text-3">{{ __('Only players of this tournament can vote.') }}</p>
                @endif
            </div>
        @endif
    </section>
@endif
