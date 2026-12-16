<x-site.layout :title="__('Sign in')" :noindex="true">
    <x-site.auth-card :title="__('Sign in')" :subtitle="__('Welcome back. Sign in with your username or email.')">
        <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
            @csrf
            <x-site.field name="login" :label="__('Username or email')" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
            <x-site.field name="password" type="password" :label="__('Password')" autocomplete="current-password" required />

            <div class="flex items-center justify-between gap-4">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                    <input type="checkbox" name="remember" value="1" checked class="size-5 rounded accent-[#BC0202]">
                    {{ __('Keep me signed in') }}
                </label>
                <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-accent hover:underline">{{ __('Forgot password?') }}</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">{{ __('Sign in') }}</button>
        </form>

        <p class="t-callout mt-8 text-center text-text-2">
            {{ __('New to RIVALO?') }}
            <a href="{{ route('register') }}" class="font-semibold text-accent hover:underline">{{ __('Create an account') }}</a>
        </p>
    </x-site.auth-card>
</x-site.layout>
