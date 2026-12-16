<x-site.layout :title="__('What do you play?')" :noindex="true">
    <div class="page py-8 md:py-14">
        <div class="mx-auto max-w-2xl fade-up">
            <p class="t-eyebrow text-accent">{{ __('Your sports') }}</p>
            <h1 class="t-large-title mt-2">{{ __('What do you play?') }}</h1>
            <p class="t-callout mt-3 text-text-2">{{ __('Choose your sports and games to see relevant tournaments. You can change this anytime.') }}</p>

            @error('discipline_ids')<x-site.alert tone="error" class="mt-6">{{ $message }}</x-site.alert>@enderror

            <form method="POST" action="{{ route('onboarding.sports') }}" class="mt-8">
                @csrf
                @method('PUT')
                <div class="space-y-8">
                    @forelse ($sports as $sport)
                        <fieldset>
                            <legend class="flex items-center gap-2.5">
                                <span class="inline-flex size-9 items-center justify-center rounded-full border border-line-strong bg-surface-raised text-accent">
                                    <x-site.icon :name="'sport-'.$sport->icon" class="size-5" />
                                </span>
                                <span class="t-title3">{{ $sport->localizedName() }}</span>
                            </legend>
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                @foreach ($sport->disciplines as $discipline)
                                    @php $checked = in_array($discipline->id, old('discipline_ids', $selected)); @endphp
                                    <label class="card flex min-h-14 cursor-pointer items-center gap-3 px-4 py-3 transition-colors hover:border-line-strong has-[:checked]:border-accent has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                                        <input type="checkbox" name="discipline_ids[]" value="{{ $discipline->id }}" @checked($checked) class="peer sr-only">
                                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full border border-line-strong text-transparent peer-checked:border-accent peer-checked:bg-accent peer-checked:text-on-accent">
                                            <x-site.icon name="check" class="size-4" />
                                        </span>
                                        <span class="t-headline">{{ $discipline->localizedName() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @empty
                        <x-site.empty-state icon="trophy" :title="__('No sports yet')" :body="__('Sports and games will appear here when RIVALO opens them.')" />
                    @endforelse
                </div>

                <div class="frosted sticky bottom-[calc(56px+env(safe-area-inset-bottom))] mt-8 -mx-4 flex flex-col-reverse gap-3 border-t border-line px-4 py-4 sm:flex-row sm:justify-end md:bottom-0 md:mx-0 md:rounded-[18px] md:border">
                    <a href="{{ session('url.intended', route('home')) }}" class="btn btn-ghost">{{ __('Skip for now') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Save and continue') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-site.layout>
