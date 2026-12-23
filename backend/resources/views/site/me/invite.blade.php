<x-site.layout :title="__('Invite friends')" :noindex="true">
    <div class="page max-w-2xl py-6 sm:py-10">
        <h1 class="t-title1">{{ __('Invite friends') }}</h1>
        <p class="t-subhead mt-1 text-text-2">{{ __('Send your link to friends. When they create an account with it, they show up here and we let you know.') }}</p>

        <section class="card mt-6 p-4" aria-label="{{ __('Your invite link') }}">
            <label for="invite-link" class="t-footnote text-text-2">{{ __('Your invite link') }}</label>
            <input id="invite-link" type="text" readonly value="{{ $link }}" dir="ltr"
                class="field-input mt-1 w-full font-mono text-[15px]" onfocus="this.select()">
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" hidden data-share data-share-url="{{ $link }}"
                    data-share-title="{{ __('Join me on RIVALO') }}" data-share-done="{{ __('Link copied') }}">
                    <x-site.icon name="share" class="size-5" /><span data-share-label>{{ __('Share link') }}</span>
                </button>
                <a class="btn btn-secondary" target="_blank" rel="noopener"
                   href="https://wa.me/?text={{ rawurlencode(__('Join me on RIVALO, local tournaments and rankings:').' '.$link) }}">
                    {{ __('Send on WhatsApp') }}
                </a>
            </div>
        </section>

        <section class="mt-8" aria-labelledby="friends">
            <h2 id="friends" class="t-title3 mb-3">
                {{ __('Friends who joined') }} <span class="t-subhead text-text-2">({{ number_format($count) }})</span>
            </h2>
            @if ($friends->isEmpty())
                <p class="t-subhead text-text-2">{{ __('Nobody has joined with your link yet.') }}</p>
            @else
                <ul class="card divide-y divide-separator">
                    @foreach ($friends as $f)
                        <li>
                            <a href="{{ route('profile.show', $f->username) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-white/5">
                                <x-site.avatar :url="$f->avatarUrl()" :name="$f->username" size="40" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $f->publicName() }}</span>
                                    <span class="t-footnote block truncate text-text-3">{{ __('Joined :date', ['date' => \App\Support\SiteFormat::date($f->created_at?->toIso8601String())]) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-site.layout>
