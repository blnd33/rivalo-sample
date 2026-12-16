<x-site.layout :title="__('Check your email')" :noindex="true">
    <x-site.auth-card :title="__('Check your email')">
        @if ($stillPending)
            <x-site.alert tone="warning" class="mb-4">{{ __("Your email isn't verified yet. Open the link in the email, then try again.") }}</x-site.alert>
        @endif
        <div class="card px-5 py-6">
            <span class="mb-4 inline-flex size-12 items-center justify-center rounded-full border border-line-strong bg-surface-raised text-accent">
                <x-site.icon name="mail" class="size-6" />
            </span>
            <p class="t-callout text-text-2">{{ __('We sent a verification link to :email. Open it on any device. A verified email is needed to join teams and register for tournaments.', ['email' => $email]) }}</p>
            <p class="t-footnote mt-3 text-text-3">{{ __('Can’t find it? Check your spam folder.') }}</p>
        </div>
        <div class="mt-6 space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-block">{{ __('Resend email') }}</button>
            </form>
            <a href="{{ route('verification.notice', ['check' => 1]) }}" class="btn btn-primary btn-block">{{ __("I've verified my email") }}</a>
            <a href="{{ route('home') }}" class="btn btn-ghost btn-block">{{ __('Do this later') }}</a>
        </div>
    </x-site.auth-card>
</x-site.layout>
