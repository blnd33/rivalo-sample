<x-site.layout :title="__('Create account')" :description="__('Create a free RIVALO account to register for tournaments, join teams and earn points from approved results.')">
    <x-site.auth-card :title="__('Create account')" :subtitle="__('Free. Register for tournaments, join teams and earn points from approved results.')">
        @if (! empty($inviter))
            <div class="card mb-5 flex items-center gap-3 p-3">
                <x-site.avatar :url="$inviter->avatarUrl()" :name="$inviter->username" size="40" />
                <p class="t-subhead">{{ __(':name invited you to RIVALO.', ['name' => $inviter->publicName()]) }}</p>
            </div>
        @endif
        <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
            @csrf
            <x-site.field name="username" :label="__('Username')" :hint="__('3–30 characters: letters, numbers, _ and . This is public.')"
                          autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+" required autofocus />
            <x-site.field name="email" type="email" :label="__('Email')" :hint="__('Private. Used for sign-in and important account messages.')"
                          autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required />
            <x-site.field name="display_name" :label="__('Display name (optional)')" :hint="__('Shown on your public profile if you allow it.')"
                          autocomplete="name" maxlength="60" />
            <x-site.field name="password" type="password" :label="__('Password')" :hint="__('At least 10 characters, with letters and numbers.')"
                          autocomplete="new-password" minlength="10" required />
            <x-site.field name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />

            @if (Route::has('legal.show'))
                <p class="t-footnote text-text-2">
                    {{ __('By creating an account you agree to the') }}
                    <a href="{{ route('legal.show', 'terms') }}" class="font-semibold text-text underline">{{ __('Terms of use') }}</a>
                    {{ __('and the') }}
                    <a href="{{ route('legal.show', 'community-guidelines') }}" class="font-semibold text-text underline">{{ __('Community guidelines') }}</a>.
                    {{ __('See how we use your data in the') }}
                    <a href="{{ route('legal.show', 'privacy') }}" class="font-semibold text-text underline">{{ __('Privacy policy') }}</a>.
                </p>
            @endif

            <button type="submit" class="btn btn-primary btn-block">{{ __('Create account') }}</button>
        </form>

        <p class="t-callout mt-8 text-center text-text-2">
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}" class="font-semibold text-tint hover:underline">{{ __('Sign in') }}</a>
        </p>
    </x-site.auth-card>
</x-site.layout>
