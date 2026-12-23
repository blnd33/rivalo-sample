<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Support\Exports;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getSubheading(): ?string
    {
        return __('Customers pay in cash when they collect or receive their order. Record the payment when you hand it over.');
    }

    protected function getHeaderActions(): array
    {
        return [
            // The orders in the list as it is filtered now.
            Action::make('xlsx')
                ->label(__('Export to Excel'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => Exports::orders($this->getFilteredTableQuery(), auth()->user())),
        ];
    }
}
