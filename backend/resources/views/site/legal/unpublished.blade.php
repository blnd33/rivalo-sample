<x-site.layout :title="\App\Http\Controllers\Site\PageController::legalTitle($slug)" :noindex="true">
    <div class="page max-w-3xl py-6 sm:py-10">
        <h1 class="t-title1 mb-6">{{ \App\Http\Controllers\Site\PageController::legalTitle($slug) }}</h1>
        <x-site.empty-state icon="info" :title="__('Not published yet')" :body="__('The RIVALO team has not published this page yet. Check back soon.')">
            <a href="{{ route('home') }}" class="btn btn-secondary">{{ __('Go to home') }}</a>
        </x-site.empty-state>
    </div>
</x-site.layout>
