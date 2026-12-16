<x-site.layout>
    <section class="page py-12 md:py-20">
        <p class="t-eyebrow text-accent">{{ __('Play. Win. Rise.') }}</p>
        <h1 class="t-large-title mt-3 max-w-2xl md:text-[56px] md:leading-[1.05]">{{ __('Your game. Your rival.') }}</h1>
        <p class="t-callout mt-4 max-w-xl text-text-2">{{ __('Join local tournaments in football, padel, cue sports and e-sports. Points come only from approved results.') }}</p>
        @guest
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Create account') }}</a>
                <a href="{{ route('login') }}" class="btn btn-secondary">{{ __('Sign in') }}</a>
            </div>
        @endguest
    </section>
</x-site.layout>
