<x-site.layout :title="__('Following')" :noindex="true">
    <div class="page max-w-2xl py-6 sm:py-10">
        <h1 class="t-title1">{{ __('Following') }}</h1>
        <p class="t-subhead mt-1 text-text-2">{{ __('We tell you when the players and teams you follow join a tournament, are about to play, or win a match.') }}</p>

        @if ($players->isEmpty() && $teams->isEmpty())
            <x-site.empty-state icon="users" class="mt-8" :title="__('You don’t follow anyone yet')"
                :body="__('Open a player’s profile or a team page and tap Follow.')" />
        @endif

        @foreach ([[__('Players'), $players, 'player'], [__('Teams'), $teams, 'team']] as [$heading, $list, $type])
            @continue($list->isEmpty())
            <section class="mt-8">
                <h2 class="t-title3 mb-3">{{ $heading }}</h2>
                <ul class="card divide-y divide-separator">
                    @foreach ($list as $item)
                        @php
                            $key = $type === 'player' ? $item->username : $item->slug;
                            $href = $type === 'player' ? route('profile.show', $item->username) : route('teams.show', $item->slug);
                            $label = $type === 'player' ? $item->publicName() : $item->name;
                            $sub = $type === 'player' ? '@'.$item->username : $item->sport?->localizedName();
                            $img = $type === 'player' ? $item->avatarUrl() : $item->logoUrl();
                        @endphp
                        <li class="flex min-h-16 items-center gap-3 px-4 py-2">
                            <a href="{{ $href }}" class="flex min-w-0 flex-1 items-center gap-3 hover:opacity-90">
                                <x-site.avatar :url="$img" :name="$label" size="40" />
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold">{{ $label }}</span>
                                    <span class="t-footnote block truncate text-text-3"><bdi>{{ $sub }}</bdi></span>
                                </span>
                            </a>
                            <form method="POST" action="{{ route('follow', [$type, $key]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-secondary btn-compact">{{ __('Unfollow') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-site.layout>
