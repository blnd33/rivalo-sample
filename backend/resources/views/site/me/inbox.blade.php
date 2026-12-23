@php
    use App\Support\InboxLink;
    use App\Support\SiteFormat;
    $tz = config('rivalo.display_timezone');
@endphp
<x-site.layout :title="__('Inbox')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl space-y-6 fade-up">
            <div>
                <a href="{{ route('me') }}" class="-ms-1 inline-flex min-h-11 items-center gap-0.5 text-[17px] text-tint hover:opacity-80">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Profile') }}
                </a>
                <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
                    <h1 class="t-large-title">{{ __('Inbox') }}</h1>
                    @if ($unread > 0)
                        <form method="POST" action="{{ route('inbox.read-all') }}">
                            @csrf
                            <button class="btn btn-secondary btn-compact"><x-site.icon name="check" class="size-4" />{{ __('Mark all as read') }}</button>
                        </form>
                    @endif
                </div>
                @if ($unread > 0)
                    <p class="t-subhead mt-1 text-text-2">{{ trans_choice(':count unread|:count unread', $unread, ['count' => $unread]) }}</p>
                @endif
            </div>

            @if ($messages->isEmpty())
                <x-site.empty-state icon="bell" :title="__('No messages yet')" :body="__('Tournament updates, team invitations and order news appear here.')" />
            @else
                <ul class="card divide-y divide-separator">
                    @foreach ($messages as $n)
                        @php $link = InboxLink::url($n); $isUnread = $n->read_at === null; @endphp
                        <li id="n-{{ $n->id }}" class="scroll-mt-24">
                            <form method="POST" action="{{ route('inbox.open', ['id' => $n->id, 'page' => $messages->currentPage() > 1 ? $messages->currentPage() : null]) }}">
                                @csrf
                                <button class="flex w-full items-start gap-3 px-5 py-4 text-start hover:bg-white/5 {{ $link || $isUnread ? 'cursor-pointer' : 'cursor-default' }}">
                                    <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $isUnread ? 'bg-accent' : 'bg-transparent' }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block {{ $isUnread ? 'font-semibold' : 'text-text-2' }}">
                                            @if ($isUnread)<span class="sr-only">{{ __('Unread') }}:</span>@endif
                                            {{ $n->title }}
                                        </span>
                                        @if ($n->body)
                                            <span class="t-subhead mt-0.5 block whitespace-pre-line break-words text-text-2">{{ $n->body }}</span>
                                        @endif
                                        <span class="t-footnote mt-1 block text-text-3">{{ SiteFormat::dateTime($n->created_at?->toIso8601String(), $tz) }}</span>
                                    </span>
                                    @if ($link)
                                        <x-site.icon name="chevron-right" class="mt-1 size-5 shrink-0 text-text-3 flip-rtl" />
                                    @endif
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <x-site.pager :page="$messages" />
            @endif

            <p class="t-footnote text-text-3">
                {{ __('Choose which messages also reach your phone in') }}
                <a href="{{ route('me.settings') }}#notifications" class="underline">{{ __('Settings') }}</a>.
            </p>
        </div>
    </div>
</x-site.layout>
