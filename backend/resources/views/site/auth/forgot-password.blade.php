<x-site.layout :title="__('Forgot password?')" :noindex="true" :back="route('login')">
    <x-site.auth-card :title="__('Forgot password?')" :subtitle="__('Enter your account email. We’ll send you a link to choose a new password.')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
            @csrf
            <x-site.field name="email" type="email" :label="__('Email')" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required autofocus />
            <button type="submit" class="btn btn-primary btn-block">{{ __('Send reset link') }}</button>
        </form>
        <p class="t-callout mt-8 text-center">
            <a href="{{ route('login') }}" class="font-semibold text-accent hover:underline">{{ __('Back to sign in') }}</a>
        </p>
    </x-site.auth-card>
</x-site.layout>
