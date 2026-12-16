<x-site.layout :title="__('Profile')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-xl fade-up">
            <h1 class="t-large-title">{{ __("You're browsing as a guest") }}</h1>
            <p class="t-callout mt-3 text-text-2">{{ __('Look around tournaments, rankings and player profiles. Create a free account to take part.') }}</p>

            <ul class="card mt-8 divide-y divide-line">
                @foreach ([
                    ['trophy', __('Register for tournaments')],
                    ['users', __('Create and join teams')],
                    ['medal', __('Earn points from approved results')],
                    ['user', __('Build your public player profile')],
                ] as [$icon, $text])
                    <li class="flex items-center gap-4 px-5 py-4">
                        <span class="inline-flex size-10 items-center justify-center rounded-full bg-surface-raised text-accent"><x-site.icon :name="$icon" class="size-5" /></span>
                        <span class="t-headline">{{ $text }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Create account') }}</a>
                <a href="{{ route('login') }}" class="btn btn-secondary">{{ __('I already have an account') }}</a>
            </div>
        </div>
    </div>
</x-site.layout>
