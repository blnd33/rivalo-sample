@php
    $privacyLabels = [
        'show_display_name' => [__('Show display name'), __('When off, only your username is shown.')],
        'show_city' => [__('Show city'), null],
        'show_teams' => [__('Show teams'), null],
        'show_tournament_history' => [__('Show tournament history'), null],
    ];
    $notificationLabels = [
        'new_tournaments' => __('New tournaments for my sports'),
        'team_invitations' => __('Team invitations'),
        'registration_updates' => __('Registration updates'),
        'check_in_reminders' => __('Check-in reminders'),
        'match_reminders' => __('Match reminders'),
        'venue_changes' => __('Venue and schedule changes'),
        'results' => __('Results'),
        'points_and_achievements' => __('Points and achievements'),
        'following' => __('Players and teams you follow'),
        'news' => __('News'),
        'orders' => __('Store orders'),
    ];
@endphp
<x-site.layout :title="__('Settings')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-10 fade-up">
            <div>
                <a href="{{ route('me') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Profile') }}
                </a>
                <h1 class="t-large-title mt-2">{{ __('Settings') }}</h1>
            </div>

            @if ($errors->any())
                <x-site.alert tone="error">{{ __('Some changes were not saved. Check the fields marked below.') }}</x-site.alert>
            @endif

            {{-- Profile and photo --}}
            <section id="profile" class="scroll-mt-24 space-y-4" aria-labelledby="profile-title">
                <h2 id="profile-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-grey" aria-hidden="true"><x-site.icon name="user" /></span>{{ __('Profile') }}</h2>

                <div class="card flex flex-wrap items-center gap-4 p-5">
                    <x-site.avatar :user="$user" size="72" />
                    <div class="min-w-[12rem] flex-1">
                        <p class="t-headline">{{ __('Profile photo') }}</p>
                        <p class="t-footnote text-text-3">{{ __('JPG, PNG or WebP, up to 5 MB. Location data is removed.') }}</p>
                        @error('avatar')<p class="field-error mt-1"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>@enderror
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('me.photo') }}" enctype="multipart/form-data" data-photo-form>
                            @csrf
                            <label class="btn btn-secondary cursor-pointer">
                                {{ $user->avatar_path ? __('Change photo') : __('Add photo') }}
                                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" required
                                       onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                            </label>
                            <noscript><button type="submit" class="btn btn-secondary mt-2">{{ __('Upload') }}</button></noscript>
                        </form>
                        @if ($user->avatar_path)
                            <form method="POST" action="{{ route('me.photo') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost">{{ __('Remove') }}</button>
                            </form>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('me.profile') }}" class="card space-y-4 p-5">
                    @csrf
                    @method('PUT')
                    <x-site.field name="display_name" :label="__('Display name')" :value="$user->display_name" maxlength="60" autocomplete="nickname"
                                  :hint="__('Your username @:username stays the same.', ['username' => $user->username])" />
                    <x-site.field name="city" :label="__('City')" :value="$user->city" maxlength="80" autocomplete="address-level2" />
                    <x-site.field name="phone" type="tel" :label="__('Phone')" :value="$user->phone" maxlength="32" autocomplete="tel"
                                  :hint="__('Private. Only used by staff on event days.')" />
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </section>

            {{-- Appearance (saved on this device) --}}
            <section id="appearance" class="scroll-mt-24 space-y-4" aria-labelledby="appearance-title">
                <h2 id="appearance-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-indigo" aria-hidden="true"><x-site.icon name="moon" /></span>{{ __('Appearance') }}</h2>
                <x-site.theme-picker class="sm:max-w-md" />
                <p class="t-footnote text-text-3">{{ __('System follows your phone or computer. Saved on this device.') }}</p>
            </section>

            {{-- Privacy --}}
            <section id="privacy" class="scroll-mt-24 space-y-4" aria-labelledby="privacy-title">
                <h2 id="privacy-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-blue" aria-hidden="true"><x-site.icon name="lock" /></span>{{ __('Privacy') }}</h2>
                <form method="POST" action="{{ route('me.privacy') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="card divide-y divide-separator">
                        @foreach ($privacyLabels as $key => [$label, $sub])
                            @include('site.me.partials.switch', ['key' => $key, 'label' => $label, 'sub' => $sub, 'on' => $privacy[$key] ?? false])
                        @endforeach
                    </div>
                    <p class="t-footnote text-text-3">{{ __('Your email, phone and payment records are always private.') }}</p>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </section>

            {{-- Notifications --}}
            <section id="notifications" class="scroll-mt-24 space-y-4" aria-labelledby="notifications-title">
                <h2 id="notifications-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-red" aria-hidden="true"><x-site.icon name="bell" /></span>{{ __('Notifications') }}</h2>
                <form method="POST" action="{{ route('me.notifications') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="card divide-y divide-separator">
                        @foreach ($notificationLabels as $key => $label)
                            @include('site.me.partials.switch', ['key' => $key, 'label' => $label, 'sub' => null, 'on' => $notifications[$key] ?? false])
                        @endforeach
                    </div>
                    <p class="t-footnote text-text-3">{{ __('Everything also arrives in your inbox. These switches control phone notifications only.') }}</p>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </section>

            {{-- Password --}}
            <section id="password" class="scroll-mt-24 space-y-4" aria-labelledby="password-title">
                <h2 id="password-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-grey" aria-hidden="true"><x-site.icon name="shield" /></span>{{ __('Change password') }}</h2>
                <form method="POST" action="{{ route('me.password') }}" class="card space-y-4 p-5">
                    @csrf
                    @method('PUT')
                    <x-site.field name="current_password" type="password" :label="__('Current password')" autocomplete="current-password" required />
                    <x-site.field name="password" type="password" :label="__('New password')" autocomplete="new-password" required
                                  :hint="__('At least 10 characters, with letters and numbers.')" />
                    <x-site.field name="password_confirmation" type="password" :label="__('Confirm new password')" autocomplete="new-password" required />
                    <p class="t-footnote text-text-3">{{ __('Other browsers and devices will be signed out.') }}</p>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">{{ __('Change password') }}</button>
                    </div>
                </form>
            </section>

            {{-- Delete account --}}
            <section id="delete" class="scroll-mt-24 space-y-4" aria-labelledby="delete-title">
                <h2 id="delete-title" class="t-title2 flex items-center gap-3"><span class="icon-tile tile-red" aria-hidden="true"><x-site.icon name="x" /></span>{{ __('Delete account') }}</h2>
                @error('deletion')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror
                @if ($deletion)
                    <div class="card space-y-4 p-5">
                        <x-site.alert tone="warning">{{ __('Deletion scheduled for :date.', ['date' => $deletion->scheduled_for->translatedFormat('j F Y')]) }}</x-site.alert>
                        <form method="POST" action="{{ route('me.delete.cancel') }}" class="flex justify-end">
                            @csrf
                            <button type="submit" class="btn btn-primary">{{ __('Keep my account') }}</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('me.delete') }}" class="card space-y-4 p-5"
                          onsubmit="return confirm(@js(__('Schedule your account for deletion?')))">
                        @csrf
                        <p class="t-callout text-text-2">{{ __('Your account will be deleted after a :days-day grace period. Sign in and cancel anytime before then. Personal data is removed; approved tournament results remain and show "Deleted player".', ['days' => $graceDays]) }}</p>
                        <div class="field">
                            <label for="f-reason" class="field-label">{{ __('Reason (optional)') }}</label>
                            <textarea id="f-reason" name="reason" rows="2" maxlength="1000" class="field-input">{{ old('reason') }}</textarea>
                        </div>
                        <x-site.field name="delete_password" type="password" :label="__('Confirm with your password')" autocomplete="current-password" required />
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-danger">{{ __('Schedule deletion') }}</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-site.layout>
