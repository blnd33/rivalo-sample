@props(['title', 'subtitle' => null])
{{-- Centered card for sign-in, sign-up and account-link pages. --}}
<div class="page flex justify-center py-8 md:py-16">
    <div class="w-full max-w-md fade-up">
        <h1 class="t-title1">{{ $title }}</h1>
        @if ($subtitle)<p class="t-callout mt-2 text-text-2">{{ $subtitle }}</p>@endif
        <div class="mt-6">{{ $slot }}</div>
    </div>
</div>
