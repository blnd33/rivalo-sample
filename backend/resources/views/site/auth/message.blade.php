<x-site.layout :title="$title" :noindex="true">
    <div class="page flex justify-center py-12 md:py-20">
        <div class="card w-full max-w-md rounded-[28px] px-6 py-10 text-center fade-up" role="status">
            <span class="mx-auto mb-4 inline-flex size-16 items-center justify-center rounded-full {{ $status === 'success' ? 'bg-success/15 text-success' : 'bg-error/15 text-error' }}">
                <x-site.icon :name="$status === 'success' ? 'check-circle' : 'alert'" class="size-7" />
            </span>
            <p class="t-eyebrow {{ $status === 'success' ? 'text-success' : 'text-error' }}">{{ $status === 'success' ? __('Done') : __('Something went wrong') }}</p>
            <h1 class="t-title2 mt-2">{{ $title }}</h1>
            <p class="t-callout mt-3 text-text-2">{{ $message }}</p>
            @isset($action)
                <a href="{{ $action['url'] }}" class="btn btn-primary btn-block mt-6">{{ $action['label'] }}</a>
            @endisset
        </div>
    </div>
</x-site.layout>
