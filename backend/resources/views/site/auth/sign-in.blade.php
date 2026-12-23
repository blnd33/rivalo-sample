<x-site.layout :title="__('Sign in')" :noindex="true">
    <x-site.auth-card :title="__('Sign in')" :subtitle="__('Welcome back. Sign in with your username or email.')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
            @csrf
            <x-site.field name="login" :label="__('Username or email')" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
            <x-site.field name="password" type="password" :label="__('Password')" autocomplete="current-password" required />

            <div class="flex items-center justify-between gap-4">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                    <input type="checkbox" name="remember" value="1" checked class="size-5 rounded accent-[var(--color-tint)]">
                    {{ __('Keep me signed in') }}
                </label>
                <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-tint hover:underline">{{ __('Forgot password?') }}</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">{{ __('Sign in') }}</button>
        </form>

        <div class="mt-6 flex items-center gap-3 text-[13px] text-text-3">
            <span class="h-px flex-1 bg-separator" aria-hidden="true"></span>{{ __('New to RIVALO?') }}<span class="h-px flex-1 bg-separator" aria-hidden="true"></span>
        </div>
        <a href="{{ route('register') }}" class="btn btn-secondary btn-block mt-4">{{ __('Create an account') }}</a>
    </x-site.auth-card>
</x-site.layout>
