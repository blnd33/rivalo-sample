@props(['type', 'target', 'following' => false, 'count' => 0])
{{-- Follow / Following toggle for a player ('player', username) or a team ('team', slug). --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    @auth('player')
        <form method="POST" action="{{ route('follow', [$type, $target]) }}">
            @csrf
            @if ($following)
                @method('DELETE')
                <button class="btn btn-secondary btn-compact" aria-pressed="true">
                    <x-site.icon name="check" class="size-4" />{{ __('Following') }}
                </button>
            @else
                <button class="btn btn-primary btn-compact" aria-pressed="false">
                    <x-site.icon name="plus" class="size-4" />{{ __('Follow') }}
                </button>
            @endif
        </form>
    @else
        <a href="{{ route('login') }}" class="btn btn-primary btn-compact"><x-site.icon name="plus" class="size-4" />{{ __('Follow') }}</a>
    @endauth
    <span class="t-footnote text-text-2">{{ trans_choice(':count follower|:count followers', $count, ['count' => number_format($count)]) }}</span>
</div>
