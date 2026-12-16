<x-site.layout :title="__('You\'re offline')" :noindex="true" :anonymous="true">
    <div class="page py-12 md:py-20">
        <x-site.empty-state icon="wifi-off" :title="__('You\'re offline')" :body="__('Check your connection and try again.')" class="mx-auto max-w-md">
            <a href="{{ url()->current() === route('offline') ? route('home') : url()->current() }}" class="btn btn-primary" onclick="location.reload(); return false;">{{ __('Try again') }}</a>
        </x-site.empty-state>
    </div>
</x-site.layout>
