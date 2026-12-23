<?php

namespace App\Filament\Resources\Venues\Pages;

use App\Filament\Resources\Venues\VenueResource;
use App\Models\Venue;
use App\Support\Audit;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditVenue extends EditRecord
{
    protected static string $resource = VenueResource::class;

    private const AUDITED = ['name', 'slug', 'city', 'address', 'map_url', 'phone', 'is_active', 'cover_path'];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn (Venue $record) => auth()->user()->can('delete', $record)),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $old = $record->only(self::AUDITED);
        $record->update($data);
        $changed = array_intersect_key($record->getChanges(), array_flip(self::AUDITED));
        if ($changed !== []) {
            Audit::record('venue.updated', $record, array_intersect_key($old, $changed), $changed);
        }

        return $record;
    }
}
