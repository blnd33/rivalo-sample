<?php

namespace App\Filament\Seller\Resources\Listings\RelationManagers;

use App\Filament\Concerns\HandlesDomainRules;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use App\Services\StoreService;
use App\Support\Money;
use App\Support\SellerContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Sizes and options of the seller's own listing. A shop that delivers its own orders sets its own
 * stock here at any time (D22). For stock RIVALO holds, it is shown but never edited here: RIVALO
 * staff count it in when the seller brings it.
 */
class SizesRelationManager extends RelationManager
{
    use HandlesDomainRules;

    private static function ownStock(): bool
    {
        return (bool) SellerContext::current()?->deliversOwnOrders();
    }

    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sizes and stock');
    }

    /** Read-only unless the listing is a draft or was sent back for changes, in an active shop. */
    public function isReadOnly(): bool
    {
        return parent::isReadOnly() || ! SellerContext::canManageShop() || ! $this->getOwnerRecord()->status->sellerEditable();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('option_label')->label(__('Size or option'))->required()->maxLength(40)->helperText(__('For example S, M, XL or One size.')),
            TextInput::make('sku')->label(__('SKU'))->required()->maxLength(40)->unique(ignoreRecord: true)
                ->helperText(__('Your own code for this size, for your stock records.')),
            TextInput::make('price_minor')->label(__('Price override (minor units)'))->integer()->minValue(1)->suffix(StoreService::currency())
                ->helperText(__('Leave empty to use the product price.')),
            TextInput::make('sort_order')->integer()->default(0),
            Toggle::make('is_active')->label(__('On sale'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        $owner = $this->getOwnerRecord();

        return $table
            ->defaultSort('sort_order')
            ->description(self::ownStock()
                ? __('Keep your stock up to date: customers can order only what is in stock.')
                : __('Stock is what RIVALO holds for you. Staff count it in when you bring it.'))
            ->columns([
                TextColumn::make('option_label')->label(__('Size or option'))->weight('semibold'),
                TextColumn::make('sku')->label(__('SKU')),
                TextColumn::make('price')->label(__('Price'))->state(fn (ProductVariant $v) => Money::format($v->unitPrice($owner), $owner->currency)),
                TextColumn::make('stock')->label(self::ownStock() ? __('In stock') : __('Stock at RIVALO'))->weight('bold')
                    ->color(fn (int $state) => $state <= 0 ? 'danger' : ($state <= 3 ? 'warning' : 'success')),
                IconColumn::make('is_active')->boolean()->label(__('On sale')),
            ])
            ->headerActions([CreateAction::make()->label(__('Add size or option'))])
            ->recordActions([
                Action::make('setStock')->label(__('Set stock'))->icon(Heroicon::OutlinedArchiveBox)
                    ->visible(fn () => self::ownStock() && SellerContext::canWrite())
                    ->fillForm(fn (ProductVariant $v) => ['stock' => $v->stock])
                    ->schema([TextInput::make('stock')->label(__('In stock'))->integer()->minValue(0)->maxValue(100000)->required()])
                    ->action(function (ProductVariant $v, array $data) {
                        self::attempt(fn () => app(InventoryService::class)->setCountByShop($v, auth()->user(), (int) $data['stock']));
                        Notification::make()->success()->title(__('Stock updated'))->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
