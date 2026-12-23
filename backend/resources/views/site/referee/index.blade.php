{{-- Courtside scoring: the matches of one running tournament, for its referees and organizers. --}}
<x-site.layout :title="__('Courtside scoring')" noindex :back="route('me')">
    <div class="page max-w-2xl py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-large-title">{{ __('Courtside scoring') }}</h1>
            <p class="t-subhead mt-2 text-text-2">{{ __('Tap a match, enter the score and approve it. It shows on the website, the app and the venue screen straight away.') }}</p>
        </header>

        @if ($tournaments->isEmpty())
            <x-site.empty-state icon="whistle" :title="__('No running tournaments')" :body="__('Tournaments you referee or organize appear here once registration closes.')" />
        @else
            @if ($tournaments->count() > 1)
                <nav aria-label="{{ __('Tournaments') }}" class="rail -mx-4 mb-6 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach ($tournaments as $t)
                        <a href="{{ route('referee', ['tournament' => $t->slug]) }}" class="chip shrink-0" @if ($chosen->is($t)) aria-current="page" @endif>{{ $t->name }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="t-title2">{{ $chosen->name }}</h2>
                <x-site.live-status :interval="15" />
            </div>

            @if ($canMessage)
                <details class="card group mb-8 p-4" @if ($errors->has('message') || $errors->has('body')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
                        <span class="t-headline flex items-center gap-2"><x-site.icon name="bell" class="size-5 text-tint" />{{ __('Message all players') }}</span>
                        <x-site.icon name="chevron-down" class="size-5 text-text-2 transition-transform group-open:rotate-180" />
                    </summary>
                    <form method="POST" action="{{ route('referee.message', $chosen) }}" class="mt-4 space-y-4">
                        @csrf
                        @error('message')<x-site.alert tone="error">{{ $message }}</x-site.alert>@enderror
                        <div class="field">
                            <label for="f-body" class="field-label">{{ __('Message') }}</label>
                            <textarea id="f-body" name="body" rows="3" minlength="3" maxlength="{{ \App\Services\AnnouncementService::EVENT_MESSAGE_MAX }}" required class="field-input"
                                      placeholder="{{ __('For example: Court 3 is delayed 20 minutes.') }}">{{ old('body') }}</textarea>
                            @error('body')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <label class="flex items-center gap-3">
                            <input type="checkbox" name="show_on_event" value="1" checked class="size-5 accent-[#FF453A]">
                            <span class="t-subhead">{{ __('Also show on the tournament page and the venue screen') }}</span>
                        </label>
                        <button class="btn btn-primary btn-block">{{ __('Send to every player') }}</button>
                    </form>
                    @if (count($updates))
                        <p class="t-footnote mt-4 text-text-3">{{ __('Shown now') }}: {{ collect($updates)->pluck('body')->join(' · ') }}</p>
                    @endif
                </details>
            @endif

            <div data-live-region="referee">

                @if ($waiting->isNotEmpty())
                    <section aria-labelledby="waiting" class="mb-8">
                        <h3 id="waiting" class="t-headline mb-2 flex items-center gap-2">
                            {{ $canApprove ? __('Waiting for your approval') : __('Waiting for a referee') }}
                            <span class="badge h-[22px] min-w-[22px] text-[13px]">{{ $waiting->count() }}</span>
                        </h3>
                        <div class="group-list">
                            @foreach ($waiting as $r)
                                @include('site.referee.partials.row', ['r' => $r, 'state' => 'waiting'])
                            @endforeach
                        </div>
                    </section>
                @endif

                <section aria-labelledby="to-score" class="mb-8">
                    <h3 id="to-score" class="t-headline mb-2">{{ __('Ready to play') }}</h3>
                    @if ($toScore->isNotEmpty())
                        <div class="group-list">
                            @foreach ($toScore as $r)
                                @include('site.referee.partials.row', ['r' => $r, 'state' => 'ready'])
                            @endforeach
                        </div>
                    @else
                        <p class="card t-subhead p-4 text-text-2">{{ __('No match is waiting for a score. Matches appear here once both opponents are known.') }}</p>
                    @endif
                </section>

                @if ($done->isNotEmpty())
                    <section aria-labelledby="done">
                        <h3 id="done" class="t-headline mb-2">{{ __('Latest results') }}</h3>
                        <div class="group-list">
                            @foreach ($done as $r)
                                @include('site.referee.partials.row', ['r' => $r, 'state' => 'done'])
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>
</x-site.layout>
