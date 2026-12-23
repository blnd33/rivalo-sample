<x-filament-panels::page>
    @php $staff = $this->staff(); @endphp
    <x-filament::section>
        <x-slot name="heading">{{ __('Staff') }}</x-slot>
        <x-slot name="description">{{ __('Up to :count people. Staff can confirm and hand over orders and update stock.', ['count' => \App\Services\SellerStaffService::MAX_STAFF]) }}</x-slot>
        @if ($staff->isEmpty())
            <p style="opacity:.7">{{ __('No staff yet. Use “Add staff” to give someone access.') }}</p>
        @else
            <ul style="display:grid;gap:.5rem">
                @foreach ($staff as $member)
                    <li style="display:flex;align-items:center;gap:.75rem;padding:.75rem .9rem;border-radius:.85rem;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08)">
                        <div style="min-width:0;flex:1">
                            <div style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $member->user->display_name ?: '@'.$member->user->username }}</div>
                            <div style="font-size:.8rem;opacity:.65"><bdi>{{ '@'.$member->user->username }}</bdi> · {{ __('Added :date', ['date' => $member->created_at->translatedFormat('j M Y')]) }}</div>
                        </div>
                        {{ ($this->removeAction)(['staff' => $member->id]) }}
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
    <x-filament-actions::modals />
</x-filament-panels::page>
