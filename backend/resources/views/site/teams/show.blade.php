@php
    $roles = ['captain' => __('Captain'), 'member' => __('Member'), 'substitute' => __('Substitute')];
    $disbanded = $team['status'] === 'disbanded';
    $members = collect($team['members'] ?? [])->sortBy(fn ($m) => array_search($m['role'], array_keys($roles), true))->values();
@endphp
<x-site.layout :title="$team['name']"
    :description="__(':name, a :sport team on RIVALO with :count players.', ['name' => $team['name'], 'sport' => $team['sport']['name'], 'count' => $team['member_count'] ?? $members->count()])"
    :image="$team['logo_url']" :image-alt="$team['name']" :noindex="$disbanded">
    <div class="page max-w-3xl py-6 sm:py-10">
        <header class="flex items-center gap-4">
            @if ($team['logo_url'])
                <img src="{{ $team['logo_url'] }}" alt="" width="80" height="80" class="size-20 shrink-0 rounded-[20px] border border-separator object-cover">
            @else
                <span class="inline-flex size-20 shrink-0 items-center justify-center rounded-[20px] border border-line-strong bg-fill text-text-2" aria-hidden="true">
                    <x-site.icon name="users" class="size-9" />
                </span>
            @endif
            <div class="min-w-0">
                <h1 class="t-title1 break-words">{{ $team['name'] }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="pill pill-neutral">{{ $team['sport']['name'] }}</span>
                    @if ($disbanded)<x-site.pill tone="warning" icon="flag">{{ __('Disbanded') }}</x-site.pill>@endif
                    @if ($team['viewer']['is_member'])<x-site.pill tone="accent" icon="check">{{ __('Your team') }}</x-site.pill>@endif
                </div>
            </div>
        </header>

        @unless ($disbanded)
            <x-site.follow-button type="team" :target="$team['slug']" :following="$follow['following']" :count="$follow['count']" class="mt-4" />
        @endunless
        @error('follow')<x-site.alert tone="error" class="mt-3">{{ $message }}</x-site.alert>@enderror
        @error('team')<x-site.alert tone="error" class="mt-6">{{ $message }}</x-site.alert>@enderror

        @if (! $disbanded && $team['viewer']['is_captain'])
            <div class="mt-6">
                <a href="{{ route('teams.manage', $team['slug']) }}" class="btn btn-primary">
                    <x-site.icon name="users" class="size-5" />{{ __('Manage team') }}
                </a>
            </div>
        @elseif (! $disbanded && $team['viewer']['is_member'])
            <form method="POST" action="{{ route('teams.leave', $team['slug']) }}" class="mt-6"
                  onsubmit="return confirm(@js(__('Leave :team?', ['team' => $team['name']])))">
                @csrf
                <button class="btn btn-secondary">
                    <x-site.icon name="log-out" class="size-5 flip-rtl" />{{ __('Leave team') }}
                </button>
            </form>
        @endif

        <section aria-labelledby="members" class="mt-8">
            <h2 id="members" class="t-title2 mb-3">
                {{ __('Members') }}
                @if ($team['sport']['team_member_limit'])<span class="t-subhead text-text-2">({{ $members->count() }}/{{ $team['sport']['team_member_limit'] }})</span>@endif
            </h2>
            @if ($members->isNotEmpty())
                <ul class="card divide-y divide-separator">
                    @foreach ($members as $m)
                        <li>
                            <a href="{{ route('profile.show', $m['user']['username']) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-white/5">
                                <x-site.avatar :url="$m['user']['avatar_url']" :name="$m['user']['name']" size="40" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $m['user']['name'] }}</span>
                                    <span class="t-footnote block truncate text-text-3"><bdi>{{ '@'.$m['user']['username'] }}</bdi></span>
                                </span>
                                <span @class(['pill', 'pill-accent' => $m['role'] === 'captain', 'pill-neutral' => $m['role'] !== 'captain'])>{{ $roles[$m['role']] ?? $m['role'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-site.empty-state icon="users" :title="__('No members')" :body="__('This team has no active members.')" />
            @endif
        </section>
    </div>
</x-site.layout>
