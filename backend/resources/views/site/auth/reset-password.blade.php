<x-site.layout :title="__('Choose a new password')" :noindex="true">
    <x-site.auth-card :title="__('Choose a new password')" :subtitle="__('All devices will be signed out.')">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-site.field name="email" type="email" :label="__('Email')" :value="$email" autocomplete="username" inputmode="email" autocapitalize="none" required />
            <x-site.field name="password" type="password" :label="__('New password')" :hint="__('At least 10 characters, with letters and numbers.')"
                          autocomplete="new-password" minlength="10" required />
            <x-site.field name="password_confirmation" type="password" :label="__('Confirm new password')" autocomplete="new-password" required />
            <button type="submit" class="btn btn-primary btn-block">{{ __('Update password') }}</button>
        </form>
    </x-site.auth-card>
</x-site.layout>
