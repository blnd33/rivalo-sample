@php
    use App\Enums\TeamRole;
    $roles = ['captain' => __('Captain'), 'member' => __('Member'), 'substitute' => __('Substitute')];
    $limit = $team->sport->team_member_limit;
    $others = $members->reject(fn ($m) => $m->role === TeamRole::Captain);
@endphp
<x-site.layout :title="__('Manage :team', ['team' => $team->name])" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-10 fade-up">
            <div>
                <a href="{{ route('me.teams') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('My teams') }}
                </a>
                <div class="mt-3 flex items-center gap-4">
                    <x-site.avatar :url="$team->logoUrl()" :name="$team->name" size="64" class="!rounded-[16px]" />
                    <div class="min-w-0">
                        <h1 class="t-title1 break-words">{{ $team->name }}</h1>
                        <p class="t-subhead text-text-2">{{ $team->sport->localizedName() }} · <a href="{{ route('teams.show', $team) }}" class="underline">{{ __('Public page') }}</a></p>
                    </div>
                </div>
            </div>

            @error('team')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror

            {{-- Members --}}
            <section aria-labelledby="members-title" class="space-y-3">
                <h2 id="members-title" class="t-title2">
                    {{ __('Members') }} @if ($limit)<span class="t-subhead text-text-2">({{ $members->count() }}/{{ $limit }})</span>@endif
                </h2>
                <ul class="card divide-y divide-separator">
                    @foreach ($members as $m)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                            <x-site.avatar :user="$m->user" size="40" />
                            <div class="min-w-[10rem] flex-1">
                                <p class="font-semibold"><bdi>{{ $m->user->display_name ?: '@'.$m->user->username }}</bdi></p>
                                <p class="t-footnote text-text-3"><bdi>{{ '@'.$m->user->username }}</bdi></p>
                            </div>
                            @if ($m->role === TeamRole::Captain)
                                <span class="pill pill-accent">{{ __('Captain') }}</span>
                            @else
                                <form method="POST" action="{{ route('teams.members.role', [$team, $m->user_id]) }}" class="flex items-center gap-2">
                                    @csrf @method('PUT')
                                    <label class="sr-only" for="role-{{ $m->user_id }}">{{ __('Role') }}</label>
                                    <select id="role-{{ $m->user_id }}" name="role" class="field-input !min-h-10 !py-2" onchange="this.form.submit()">
                                        <option value="member" @selected($m->role === TeamRole::Member)>{{ __('Member') }}</option>
                                        <option value="substitute" @selected($m->role === TeamRole::Substitute)>{{ __('Substitute') }}</option>
                                    </select>
                                    <noscript><button class="btn btn-secondary btn-compact">{{ __('Save') }}</button></noscript>
                                </form>
                                <form method="POST" action="{{ route('teams.members.remove', [$team, $m->user_id]) }}"
                                      onsubmit="return confirm(@js(__('Remove @:username from the team?', ['username' => $m->user->username])))">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-compact text-error">{{ __('Remove') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Invite --}}
            <section id="invite" aria-labelledby="invite-title" class="scroll-mt-24 space-y-3">
                <h2 id="invite-title" class="t-title2">{{ __('Invite a player') }}</h2>
                @if ($limit && $members->count() + $invitations->count() >= $limit)
                    <x-site.alert tone="info">{{ __('The team is full. Remove a player or cancel an invitation to invite someone else.') }}</x-site.alert>
                @else
                    <form method="POST" action="{{ route('teams.invite', $team) }}" class="card space-y-4 p-5">
                        @csrf
                        <x-site.field name="username" :label="__('Username')" maxlength="31" autocomplete="off" autocapitalize="none" spellcheck="false" required
                                      :hint="__('Players find their username on their profile. The invitation lasts :days days.', ['days' => \App\Services\TeamService::INVITATION_TTL_DAYS])" />
                        <div class="field">
                            <label for="f-role" class="field-label">{{ __('Role') }}</label>
                            <select id="f-role" name="role" class="field-input">
                                <option value="member" @selected(old('role') !== 'substitute')>{{ __('Member') }}</option>
                                <option value="substitute" @selected(old('role') === 'substitute')>{{ __('Substitute') }}</option>
                            </select>
                        </div>
                        <div class="flex justify-end"><button class="btn btn-primary">{{ __('Send invitation') }}</button></div>
                    </form>
                @endif

                @if ($invitations->isNotEmpty())
                    <h3 class="t-headline pt-2">{{ __('Waiting for an answer') }}</h3>
                    <ul class="card divide-y divide-separator">
                        @foreach ($invitations as $inv)
                            <li class="flex items-center gap-3 px-5 py-3">
                                <x-site.avatar :user="$inv->invitedUser" size="36" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold"><bdi>{{ '@'.$inv->invitedUser?->username }}</bdi></p>
                                    <p class="t-footnote text-text-3">{{ $roles[$inv->role->value] ?? $inv->role->value }} · {{ __('expires :date', ['date' => $inv->expires_at->translatedFormat('j M')]) }}</p>
                                </div>
                                <form method="POST" action="{{ route('teams.invitations.revoke', [$team, $inv]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-compact">{{ __('Cancel') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Name and logo --}}
            <section aria-labelledby="details-title" class="space-y-3">
                <h2 id="details-title" class="t-title2">{{ __('Name and logo') }}</h2>
                <form method="POST" action="{{ route('teams.rename', $team) }}" class="card space-y-4 p-5">
                    @csrf @method('PUT')
                    <x-site.field name="name" :label="__('Team name')" :value="$team->name" maxlength="60" minlength="2" required />
                    <div class="flex justify-end"><button class="btn btn-primary">{{ __('Save') }}</button></div>
                </form>
                <form method="POST" action="{{ route('teams.logo', $team) }}" enctype="multipart/form-data" class="card flex flex-wrap items-center gap-4 p-5">
                    @csrf
                    <x-site.avatar :url="$team->logoUrl()" :name="$team->name" size="56" class="!rounded-[14px]" />
                    <div class="min-w-[12rem] flex-1">
                        <p class="t-headline">{{ __('Team logo') }}</p>
                        <p class="t-footnote text-text-3">{{ __('JPG, PNG or WebP, up to 3 MB. Use only images you own.') }}</p>
                        @error('logo')<p class="field-error"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>@enderror
                    </div>
                    <label class="btn btn-secondary cursor-pointer">
                        {{ $team->logo_path ? __('Change logo') : __('Add logo') }}
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="sr-only" required onchange="this.form.submit()">
                    </label>
                    <noscript><button class="btn btn-secondary">{{ __('Upload') }}</button></noscript>
                </form>
            </section>

            {{-- Captaincy --}}
            <section aria-labelledby="captain-title" class="space-y-3">
                <h2 id="captain-title" class="t-title2">{{ __('Hand over captaincy') }}</h2>
                @if ($transfer)
                    <div class="card flex flex-wrap items-center gap-3 p-5">
                        <p class="min-w-[12rem] flex-1">{{ __('Waiting for @:username to accept captaincy.', ['username' => $transfer->toUser?->username]) }}</p>
                        <form method="POST" action="{{ route('teams.transfer.cancel', [$team, $transfer]) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-secondary btn-compact">{{ __('Cancel offer') }}</button>
                        </form>
                    </div>
                @elseif ($others->isEmpty())
                    <p class="t-callout text-text-2">{{ __('Invite players first. Captaincy can go to another member of the team.') }}</p>
                @else
                    <form method="POST" action="{{ route('teams.transfer', $team) }}" class="card space-y-4 p-5">
                        @csrf
                        <p class="t-callout text-text-2">{{ __('The player you choose becomes captain once they accept. You stay in the team as a member.') }}</p>
                        <div class="field">
                            <label for="f-member" class="field-label">{{ __('New captain') }}</label>
                            <select id="f-member" name="member_id" class="field-input" required>
                                @foreach ($others as $m)
                                    <option value="{{ $m->user_id }}">{{ ($m->user->display_name ? $m->user->display_name.' · ' : '').'@'.$m->user->username }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex justify-end"><button class="btn btn-secondary">{{ __('Offer captaincy') }}</button></div>
                    </form>
                @endif
            </section>

            {{-- Disband --}}
            <section aria-labelledby="disband-title" class="space-y-3">
                <h2 id="disband-title" class="t-title2">{{ __('Disband team') }}</h2>
                <form method="POST" action="{{ route('teams.disband', $team) }}" class="card space-y-4 p-5"
                      onsubmit="return confirm(@js(__('Disband :team? Every player leaves the team. This cannot be undone.', ['team' => $team->name])))">
                    @csrf
                    <p class="t-callout text-text-2">{{ __('Every player leaves the team and open invitations are cancelled. Past results stay in tournament history. Cancel the team\'s tournament registrations first.') }}</p>
                    <div class="flex justify-end"><button class="btn btn-danger">{{ __('Disband team') }}</button></div>
                </form>
            </section>
        </div>
    </div>
</x-site.layout>
