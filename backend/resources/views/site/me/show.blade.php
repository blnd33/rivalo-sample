@php
    $inboxUnread = \App\Models\UserNotification::where('user_id', $user->id)->whereNull('read_at')->count();
    $teamInvites = $user->teamInvitations()->where('status', \App\Enums\InvitationStatus::Pending->value)->where('expires_at', '>', now())->count()
        + \App\Models\CaptainTransfer::query()->where('to_user_id', $user->id)->where('status', \App\Enums\CaptainTransferStatus::Pending->value)->count();
    $chevron = '<svg class="list-chevron flip-rtl" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
@endphp
<x-site.layout :title="__('Profile')" :noindex="true">
    <div class="page relative isolate py-8 md:py-14">
        <div class="pointer-events-none absolute start-1/2 top-0 -z-10 h-80 w-screen -translate-x-1/2 bg-[radial-gradient(60%_100%_at_50%_0%,var(--page-glow)_0%,transparent_100%)] rtl:translate-x-1/2" aria-hidden="true"></div>
        <div class="mx-auto max-w-2xl space-y-7 fade-up">
            <section class="flex flex-col items-center text-center">
                <span class="rounded-full shadow-[0_0_0_4px_var(--color-bg),0_0_0_6px_rgb(52_120_255/0.6)]">
                    <x-site.avatar :user="$user" size="96" />
                </span>
                <h1 class="t-title2 mt-4 max-w-full truncate">{{ $user->display_name ?: '@'.$user->username }}</h1>
                <p class="t-subhead mt-0.5 text-text-2"><bdi>{{ '@'.$user->username }}</bdi> · {{ __('Member since :date', ['date' => $user->created_at?->translatedFormat('F Y')]) }}</p>
            </section>

            <x-site.player-stats :stats="$stats" />

            @if (count($recentMatches))
                <section aria-labelledby="recent-matches">
                    <div class="mb-2 flex items-baseline justify-between gap-3 px-1">
                        <h2 id="recent-matches" class="t-headline">{{ __('Recent matches') }}</h2>
                        <a href="{{ route('profile.show', $user->username) }}" class="t-subhead text-tint hover:opacity-80">{{ __('See all') }}</a>
                    </div>
                    <x-site.match-history :matches="$recentMatches" />
                </section>
            @endif

            <section class="group-list with-icons" aria-label="{{ __('Email') }}">
                <div class="list-row">
                    <span class="icon-tile tile-blue"><x-site.icon name="mail" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="t-footnote text-text-3">{{ __('Email') }} · {{ __('Private') }}</p>
                        <p class="truncate">{{ $user->email }}</p>
                    </div>
                    @if ($user->hasVerifiedEmail())
                        <x-site.pill tone="success" icon="check">{{ __('Verified') }}</x-site.pill>
                    @else
                        <a href="{{ route('verification.notice') }}"><x-site.pill tone="warning" icon="alert">{{ __('Not verified') }}</x-site.pill></a>
                    @endif
                </div>
                <a href="{{ route('onboarding.sports') }}" class="list-row">
                    <span class="icon-tile tile-orange"><x-site.icon name="star" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="t-footnote text-text-3">{{ __('Sports & games') }}</p>
                        <p class="truncate">{{ $disciplines->isEmpty() ? __('No sports selected yet.') : $disciplines->map->localizedName()->join(', ') }}</p>
                    </div>
                    {!! $chevron !!}
                </a>
            </section>

            @if ($scoringCount > 0)
                <section class="group-list with-icons" aria-label="{{ __('Tournament staff') }}">
                    <a href="{{ route('referee') }}" class="list-row">
                        <span class="icon-tile tile-red"><x-site.icon name="whistle" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate">{{ __('Courtside scoring') }}</p>
                            <p class="t-footnote truncate text-text-3">{{ trans_choice('Enter and approve scores · :count running tournament|Enter and approve scores · :count running tournaments', $scoringCount, ['count' => $scoringCount]) }}</p>
                        </div>
                        {!! $chevron !!}
                    </a>
                </section>
            @endif

            <section class="group-list with-icons" aria-label="{{ __('Profile') }}">
                <a href="{{ route('me.tournaments') }}" class="list-row">
                    <span class="icon-tile tile-red"><x-site.icon name="trophy" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('My tournaments') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Registrations and check-in codes') }}</p>
                    </div>
                    {!! $chevron !!}
                </a>
                <a href="{{ route('me.invite') }}" class="list-row">
                    <span class="icon-tile tile-green"><x-site.icon name="share" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('Invite friends') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Your personal link and who joined with it') }}</p>
                    </div>
                    {!! $chevron !!}
                </a>
                <a href="{{ route('me.following') }}" class="list-row">
                    <span class="icon-tile tile-orange"><x-site.icon name="users" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('Following') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Players and teams you follow') }}</p>
                    </div>
                    {!! $chevron !!}
                </a>
                <a href="{{ route('inbox') }}" class="list-row">
                    <span class="icon-tile tile-blue"><x-site.icon name="bell" /></span>
                    <p class="min-w-0 flex-1 truncate">{{ __('Inbox') }}</p>
                    @if ($inboxUnread > 0)
                        <span class="badge h-[22px] min-w-[22px] text-[13px]" aria-hidden="true">{{ $inboxUnread > 99 ? '99+' : $inboxUnread }}</span>
                        <span class="sr-only">{{ trans_choice(':count unread|:count unread', $inboxUnread, ['count' => $inboxUnread]) }}</span>
                    @endif
                    {!! $chevron !!}
                </a>
                <a href="{{ route('me.teams') }}" class="list-row">
                    <span class="icon-tile tile-green"><x-site.icon name="users" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('My teams') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Create a team, invite players, answer invitations') }}</p>
                    </div>
                    @if ($teamInvites > 0)
                        <span class="pill pill-accent">{{ trans_choice(':count invitation|:count invitations', $teamInvites, ['count' => $teamInvites]) }}</span>
                    @endif
                    {!! $chevron !!}
                </a>
                @if (\App\Http\Controllers\Site\StoreController::open())
                    <a href="{{ route('orders.index') }}" class="list-row">
                        <span class="icon-tile tile-orange"><x-site.icon name="bag" /></span>
                        <p class="min-w-0 flex-1 truncate">{{ __('My orders') }}</p>
                        {!! $chevron !!}
                    </a>
                @endif
            </section>

            <section class="group-list with-icons" aria-label="{{ __('Settings') }}">
                <a href="{{ route('me.settings') }}" class="list-row">
                    <span class="icon-tile tile-grey"><x-site.icon name="user" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('Settings') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Profile, photo, privacy, notifications, password') }}</p>
                    </div>
                    {!! $chevron !!}
                </a>
                @if (\App\Services\SellerService::marketplaceOpen())
                    <a href="{{ route('sell') }}" class="list-row">
                        <span class="icon-tile tile-purple"><x-site.icon name="bag" /></span>
                        <p class="min-w-0 flex-1 truncate">{{ __('Sell on RIVALO') }}</p>
                        {!! $chevron !!}
                    </a>
                @endif
            </section>

            @if ($user->status === \App\Enums\UserStatus::PendingDeletion)
                <x-site.alert tone="warning">{{ __('Your account is scheduled for deletion.') }} <a href="{{ route('me.settings') }}#delete" class="font-semibold underline">{{ __('Keep my account') }}</a></x-site.alert>
            @endif

            <form method="POST" action="{{ route('logout') }}" data-sign-out>
                @csrf
                <button type="submit" class="group-list list-row w-full justify-center font-semibold text-tint">
                    <x-site.icon name="log-out" class="size-5 flip-rtl" />
                    {{ __('Sign out') }}
                </button>
            </form>
        </div>
    </div>
</x-site.layout>
