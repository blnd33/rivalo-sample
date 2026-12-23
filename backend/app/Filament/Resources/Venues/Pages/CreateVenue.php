<?php

namespace App\Filament\Resources\Venues\Pages;

use App\Filament\Resources\Venues\VenueResource;
use App\Support\Audit;
use Filament\Resources\Pages\CreateRecord;

class CreateVenue extends CreateRecord
{
    protected static string $resource = VenueResource::class;

    protected function afterCreate(): void
    {
        Audit::record('venue.created', $this->record, new: $this->record->only(['name', 'city', 'is_active']));
    }
}
