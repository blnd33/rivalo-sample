@php
    $roles = ['captain' => __('Captain'), 'member' => __('Member'), 'substitute' => __('Substitute')];
@endphp
<x-site.layout :title="__('My teams')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-10 fade-up">
            <div>
                <a href="{{ route('me') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Profile') }}
                </a>
                <h1 class="t-large-title mt-2">{{ __('My teams') }}</h1>
            </div>

            @error('teams')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror

            {{-- Invitations and captain nominations addressed to me --}}
            @if ($invitations->isNotEmpty() || $transfers->isNotEmpty())
                <section aria-labelledby="inv-title" class="space-y-3">
                    <h2 id="inv-title" class="t-title2">{{ __('Invitations') }}</h2>
                    <ul class="card divide-y divide-separator">
                        @foreach ($invitations as $inv)
                            <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                                <x-site.avatar :url="$inv->team->logoUrl()" :name="$inv->team->name" size="44" />
                                <div class="min-w-[12rem] flex-1">
                                    <p class="t-headline">{{ $inv->team->name }}</p>
                                    <p class="t-footnote text-text-3">
                                        {{ __(':sport · as :role · from @:username', ['sport' => $inv->team->sport->localizedName(), 'role' => $roles[$inv->role->value] ?? $inv->role->value, 'username' => $inv->invitedBy?->username]) }}
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('invitations.decline', $inv) }}">@csrf<button class="btn btn-ghost btn-compact">{{ __('Decline') }}</button></form>
                                    <form method="POST" action="{{ route('invitations.accept', $inv) }}">@csrf<button class="btn btn-primary btn-compact">{{ __('Join team') }}</button></form>
                                </div>
                            </li>
                        @endforeach
                        @foreach ($transfers as $tr)
                            <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-line-strong bg-fill text-tint"><x-site.icon name="star" class="size-5" /></span>
                                <div class="min-w-[12rem] flex-1">
                                    <p class="t-headline">{{ __('Become captain of :team?', ['team' => $tr->team->name]) }}</p>
                                    <p class="t-footnote text-text-3">{{ __('Offered by @:username', ['username' => $tr->fromUser?->username]) }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('captain-transfers.respond', $tr) }}">@csrf<input type="hidden" name="accept" value="0"><button class="btn btn-ghost btn-compact">{{ __('Decline') }}</button></form>
                                    <form method="POST" action="{{ route('captain-transfers.respond', $tr) }}">@csrf<input type="hidden" name="accept" value="1"><button class="btn btn-primary btn-compact">{{ __('Accept') }}</button></form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- My teams --}}
            <section aria-labelledby="teams-title" class="space-y-3">
                <h2 id="teams-title" class="t-title2">{{ __('Your teams') }}</h2>
                @if ($teams->isEmpty())
                    <x-site.empty-state icon="users" :title="__('No teams yet')" :body="__('Create a team below, or ask a captain to invite you by your username @:username.', ['username' => $user->username])" />
                @else
                    <ul class="card divide-y divide-separator">
                        @foreach ($teams as $team)
                            @php $captain = $team->captain_id === $user->id; @endphp
                            <li>
                                <a href="{{ $captain ? route('teams.manage', $team) : route('teams.show', $team) }}" class="flex min-h-16 items-center gap-3 px-5 py-3 hover:bg-white/5">
                                    <x-site.avatar :url="$team->logoUrl()" :name="$team->name" size="44" />
                                    <span class="min-w-0 flex-1">
                                        <span class="t-headline block truncate">{{ $team->name }}</span>
                                        <span class="t-footnote block truncate text-text-3">
                                            {{ $team->sport->localizedName() }} · {{ trans_choice(':count player|:count players', $team->active_memberships_count) }}
                                        </span>
                                    </span>
                                    @if ($captain)<span class="pill pill-accent">{{ __('Captain') }}</span>@endif
                                    <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Create a team --}}
            <section id="create" aria-labelledby="create-title" class="scroll-mt-24 space-y-3">
                <h2 id="create-title" class="t-title2">{{ __('Create a team') }}</h2>
                @if (! $user->hasVerifiedEmail())
                    <x-site.alert tone="warning">{{ __('Verify your email to create or join teams.') }} <a href="{{ route('verification.notice') }}" class="font-semibold underline">{{ __('Verify email') }}</a></x-site.alert>
                @elseif ($sports->isEmpty())
                    <x-site.alert tone="info">{{ __('No team sports are open yet.') }}</x-site.alert>
                @else
                    <form method="POST" action="{{ route('me.teams.store') }}" class="card space-y-4 p-5">
                        @csrf
                        <div class="field">
                            <label for="f-sport_id" class="field-label">{{ __('Sport') }}</label>
                            <select id="f-sport_id" name="sport_id" class="field-input" required>
                                @foreach ($sports as $sport)
                                    <option value="{{ $sport->id }}" @selected(old('sport_id') == $sport->id)>
                                        {{ $sport->localizedName() }} · {{ __('up to :count players', ['count' => $sport->team_member_limit]) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <x-site.field name="name" :label="__('Team name')" maxlength="60" minlength="2" required :hint="__('You will be the captain.')" />
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary">{{ __('Create team') }}</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-site.layout>
