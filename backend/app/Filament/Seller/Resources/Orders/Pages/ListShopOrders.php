<?php

namespace App\Filament\Seller\Resources\Orders\Pages;

use App\Filament\Seller\Resources\Orders\ShopOrderResource;
use App\Support\Exports;
use App\Support\SellerContext;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListShopOrders extends ListRecords
{
    protected static string $resource = ShopOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // The orders in the list as it is filtered now (this shop's orders only).
            Action::make('xlsx')
                ->label(__('Download Excel'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => Exports::orders($this->getFilteredTableQuery(), auth()->user(), SellerContext::current())),
        ];
    }
}
