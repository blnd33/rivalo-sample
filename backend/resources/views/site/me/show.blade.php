<x-site.layout :title="__('Profile')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-6 fade-up">
            <section class="flex items-center gap-4">
                <x-site.avatar :user="$user" size="72" />
                <div class="min-w-0">
                    <h1 class="t-title1 truncate">{{ $user->display_name ?: '@'.$user->username }}</h1>
                    <p class="t-subhead text-text-2">{{ '@'.$user->username }} · {{ __('Member since :date', ['date' => $user->created_at?->translatedFormat('F Y')]) }}</p>
                </div>
            </section>

            <section class="card divide-y divide-line">
                <div class="flex items-center gap-3 px-5 py-4">
                    <x-site.icon name="mail" class="size-5 text-text-2" />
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
                <a href="{{ route('onboarding.sports') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                    <x-site.icon name="trophy" class="size-5 text-text-2" />
                    <div class="min-w-0 flex-1">
                        <p class="t-footnote text-text-3">{{ __('Sports & games') }}</p>
                        <p class="truncate">{{ $disciplines->isEmpty() ? __('No sports selected yet.') : $disciplines->map->localizedName()->join(', ') }}</p>
                    </div>
                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                </a>
                <a href="{{ route('me.tournaments') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                    <x-site.icon name="trophy" class="size-5 text-text-2" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('My tournaments') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Registrations and check-in codes') }}</p>
                    </div>
                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                </a>
                @php $inboxUnread = \App\Models\UserNotification::where('user_id', $user->id)->whereNull('read_at')->count(); @endphp
                <a href="{{ route('inbox') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                    <x-site.icon name="bell" class="size-5 text-text-2" />
                    <p class="min-w-0 flex-1 truncate">{{ __('Inbox') }}</p>
                    @if ($inboxUnread > 0)
                        <span class="pill pill-accent">{{ trans_choice(':count unread|:count unread', $inboxUnread, ['count' => $inboxUnread]) }}</span>
                    @endif
                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                </a>
                @php
                    $teamInvites = $user->teamInvitations()->where('status', \App\Enums\InvitationStatus::Pending->value)->where('expires_at', '>', now())->count()
                        + \App\Models\CaptainTransfer::query()->where('to_user_id', $user->id)->where('status', \App\Enums\CaptainTransferStatus::Pending->value)->count();
                @endphp
                <a href="{{ route('me.teams') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                    <x-site.icon name="users" class="size-5 text-text-2" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('My teams') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Create a team, invite players, answer invitations') }}</p>
                    </div>
                    @if ($teamInvites > 0)
                        <span class="pill pill-accent">{{ trans_choice(':count invitation|:count invitations', $teamInvites, ['count' => $teamInvites]) }}</span>
                    @endif
                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                </a>
                <a href="{{ route('me.settings') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                    <x-site.icon name="user" class="size-5 text-text-2" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate">{{ __('Settings') }}</p>
                        <p class="t-footnote truncate text-text-3">{{ __('Profile, photo, privacy, notifications, password') }}</p>
                    </div>
                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                </a>
                @if (\App\Http\Controllers\Site\StoreController::open())
                    <a href="{{ route('orders.index') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                        <x-site.icon name="list" class="size-5 text-text-2" />
                        <p class="min-w-0 flex-1 truncate">{{ __('My orders') }}</p>
                        <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                    </a>
                @endif
                @if (\App\Services\SellerService::marketplaceOpen())
                    <a href="{{ route('sell') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-surface-raised">
                        <x-site.icon name="bag" class="size-5 text-text-2" />
                        <p class="min-w-0 flex-1 truncate">{{ __('Sell on RIVALO') }}</p>
                        <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                    </a>
                @endif
            </section>

            @if ($user->status === \App\Enums\UserStatus::PendingDeletion)
                <x-site.alert tone="warning">{{ __('Your account is scheduled for deletion.') }} <a href="{{ route('me.settings') }}#delete" class="font-semibold underline">{{ __('Keep my account') }}</a></x-site.alert>
            @endif

            <form method="POST" action="{{ route('logout') }}" data-sign-out>
                @csrf
                <button type="submit" class="btn btn-secondary btn-block">
                    <x-site.icon name="log-out" class="size-5 flip-rtl" />
                    {{ __('Sign out') }}
                </button>
            </form>
        </div>
    </div>
</x-site.layout>
