{{-- Find a partner (PartnerService::board): pair tournaments while registration is open. --}}
@if ($partners)
    @php $since = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->diffForHumans() : null; @endphp
    <section id="partners" class="card mt-4 rounded-[20px] p-5" aria-labelledby="partners-title">
        <h2 id="partners-title" class="t-title3 flex items-center gap-2"><x-site.icon name="users" class="size-5 text-tint" />{{ __('Find a partner') }}</h2>
        <p class="t-footnote mt-1 text-text-2">{{ __('No partner yet? Post here, or offer to play with someone. When they pick you, you’re both registered together.') }}</p>

        @error('partners')<x-site.alert tone="error" class="mt-3" role="alert">{{ $message }}</x-site.alert>@enderror

        {{-- My post and the replies to it --}}
        @if ($partners['mine'])
            <div class="mt-4 rounded-[14px] bg-fill p-3">
                <p class="t-footnote text-text-2">{{ __('Your post') }}</p>
                <p class="t-subhead mt-0.5">{{ $partners['mine']['note'] ?: __('Looking for a partner.') }}</p>
                @forelse ($partners['mine']['replies'] as $r)
                    <div class="mt-3 border-t border-separator pt-3">
                        <a href="{{ route('profile.show', $r['player']['username']) }}" class="flex items-center gap-2 hover:opacity-90">
                            <x-site.avatar :url="$r['player']['avatar_url']" :name="$r['player']['username']" size="32" />
                            <span class="min-w-0 truncate font-semibold">{{ $r['player']['name'] }}</span>
                        </a>
                        @if ($r['message'])<p class="t-subhead mt-1 text-text-2">{{ $r['message'] }}</p>@endif
                        <div class="mt-2 flex gap-2">
                            <form method="POST" action="{{ route('partners.accept', $r['id']) }}"
                                  onsubmit="return confirm(@js(__('Team up with :name? You’ll both be registered for this tournament.', ['name' => $r['player']['name']])))">
                                @csrf
                                <button class="btn btn-primary btn-compact"><x-site.icon name="check" class="size-4" />{{ __('Team up') }}</button>
                            </form>
                            <form method="POST" action="{{ route('partners.decline', $r['id']) }}">
                                @csrf
                                <button class="btn btn-secondary btn-compact">{{ __('No thanks') }}</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="t-footnote mt-2 text-text-3">{{ __('No replies yet. We’ll tell you when someone offers.') }}</p>
                @endforelse
                <form method="POST" action="{{ route('partners.destroy', $partners['mine']['id']) }}" class="mt-3">
                    @csrf @method('DELETE')
                    <button class="btn btn-ghost btn-compact -ms-2 text-text-2">{{ __('Remove my post') }}</button>
                </form>
            </div>
        @elseif ($partners['can_post'])
            <details class="mt-4" @if ($errors->has('note')) open @endif>
                <summary class="btn btn-secondary btn-block cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    <x-site.icon name="plus" class="size-5" />{{ __('I need a partner') }}
                </summary>
                <form method="POST" action="{{ route('partners.store', $t['slug']) }}" class="mt-3 space-y-3">
                    @csrf
                    <x-site.field name="note" :label="__('A few words (optional)')" :hint="__('Your level, when you can play, anything that helps.')" maxlength="200" />
                    <button class="btn btn-primary btn-block">{{ __('Post') }}</button>
                </form>
            </details>
        @elseif (! auth()->check())
            <a href="{{ route('login', ['return' => '/tournaments/'.$t['slug'].'#partners']) }}" class="btn btn-secondary btn-block mt-4">{{ __('Sign in to find a partner') }}</a>
        @endif

        {{-- Other players' posts --}}
        @if (count($partners['requests']))
            <ul class="mt-4 space-y-3">
                @foreach ($partners['requests'] as $req)
                    <li class="rounded-[14px] border border-separator p-3">
                        <a href="{{ route('profile.show', $req['player']['username']) }}" class="flex items-center gap-2 hover:opacity-90">
                            <x-site.avatar :url="$req['player']['avatar_url']" :name="$req['player']['username']" size="32" />
                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $req['player']['name'] }}</span>
                            <span class="t-caption shrink-0 text-text-3">{{ $since($req['posted_at']) }}</span>
                        </a>
                        <p class="t-subhead mt-1.5 text-text-2">{{ $req['note'] ?: __('Looking for a partner.') }}</p>
                        @auth('player')
                            @if ($req['my_reply'] === 'pending')
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <x-site.pill tone="success" icon="check">{{ __('You offered') }}</x-site.pill>
                                    <form method="POST" action="{{ route('partners.reply', $req['id']) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-compact text-text-2">{{ __('Withdraw') }}</button>
                                    </form>
                                </div>
                            @elseif ($req['my_reply'] === 'declined')
                                <p class="t-footnote mt-2 text-text-3">{{ __('They chose someone else.') }}</p>
                            @elseif (! $partners['registered'])
                                <details class="mt-2">
                                    <summary class="btn btn-primary btn-compact cursor-pointer list-none [&::-webkit-details-marker]:hidden">{{ __('Play with :name', ['name' => $req['player']['name']]) }}</summary>
                                    <form method="POST" action="{{ route('partners.reply', $req['id']) }}" class="mt-2 space-y-2">
                                        @csrf
                                        <x-site.field name="message" :label="__('Message (optional)')" maxlength="200" />
                                        <button class="btn btn-primary btn-compact">{{ __('Send') }}</button>
                                    </form>
                                </details>
                            @endif
                        @endauth
                    </li>
                @endforeach
            </ul>
        @elseif (! $partners['mine'])
            <p class="t-footnote mt-4 text-text-3">{{ __('Nobody is looking for a partner right now.') }}</p>
        @endif
    </section>
@endif
