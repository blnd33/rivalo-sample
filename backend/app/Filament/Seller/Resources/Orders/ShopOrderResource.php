<?php

namespace App\Filament\Seller\Resources\Orders;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource as AdminOrderResource;
use App\Filament\Seller\Resources\Orders\Pages\ListShopOrders;
use App\Filament\Seller\Resources\Orders\Pages\ViewShopOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use App\Support\SellerContext;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Orders a shop hands over itself (D22). The shop sees the customer's name, phone number and
 * address (the customer agreed at checkout), contacts the customer, and moves the order on:
 * confirm, ready or on its way, handed over and paid. Completing it adds RIVALO's commission to
 * the shop's statement.
 */
class ShopOrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'orders';

    protected static ?string $recordTitleAttribute = 'number';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('seller_id', SellerContext::id() ?? 0);
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Order::where('seller_id', SellerContext::id() ?? 0)->where('status', OrderStatus::Placed->value)->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withSum('items as item_count', 'quantity'))
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('placed_at')->label(__('Ordered'))->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('number')->label(__('Order'))->weight('bold')->searchable(),
                TextColumn::make('recipient_name')->label(__('Customer'))->description(fn (Order $o) => $o->recipient_phone),
                TextColumn::make('fulfillment')->label(__('Handover'))
                    ->formatStateUsing(fn (Fulfillment $state) => $state === Fulfillment::Pickup ? __('Pickup') : __('Delivery'))
                    ->description(fn (Order $o) => $o->fulfillment === Fulfillment::Delivery ? $o->delivery_address : null)->wrap(),
                TextColumn::make('item_count')->label(__('Items')),
                TextColumn::make('total_minor')->label(__('Total'))->state(fn (Order $o) => Money::format($o->total_minor, $o->currency)),
                TextColumn::make('channel')->label(__('From'))->badge()->color('gray')
                    ->formatStateUsing(fn (OrderChannel $state) => $state->label()),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => AdminOrderResource::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(OrderStatus::options()),
            ])
            ->recordActions([ViewAction::make()])
            ->emptyStateHeading(__('No orders yet'))
            ->emptyStateDescription(__('When a customer orders your products, the order appears here and you get a notification.'));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make(__('Customer'))->columnSpan(2)->columns(2)
                ->description(__('The customer agreed to share these details with your shop for this order only.'))
                ->schema([
                    TextEntry::make('recipient_name')->label(__('Name')),
                    TextEntry::make('recipient_phone')->label(__('Phone'))
                        ->formatStateUsing(fn (?string $state) => $state ? new HtmlString('<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $state)).'" style="text-decoration:underline">'.e($state).'</a>') : '—'),
                    TextEntry::make('fulfillment')->label(__('Handover'))
                        ->formatStateUsing(fn (Fulfillment $state) => $state === Fulfillment::Pickup ? __('Pickup at your shop') : __('You deliver')),
                    TextEntry::make('where')->label(fn (Order $o) => $o->fulfillment === Fulfillment::Pickup ? __('Pickup address') : __('Delivery address'))
                        ->state(fn (Order $o) => $o->fulfillment === Fulfillment::Pickup ? $o->pickup_address : $o->delivery_address),
                    TextEntry::make('customer_note')->label(__('Note from the customer'))->placeholder('—')->columnSpanFull(),
                ]),
            Section::make(__('Payment'))->columnSpan(1)->schema([
                TextEntry::make('total_minor')->label(__('Collect in cash'))->weight('bold')->state(fn (Order $o) => Money::format($o->total_minor, $o->currency)),
                TextEntry::make('delivery_fee_minor')->label(__('Your delivery fee'))->state(fn (Order $o) => Money::format($o->delivery_fee_minor, $o->currency)),
                TextEntry::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => AdminOrderResource::statusColor($state)),
                TextEntry::make('cancel_reason')->label(__('Why it was cancelled'))->visible(fn (Order $o) => $o->status === OrderStatus::Cancelled),
            ]),
            Section::make(__('Items'))->columnSpanFull()->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('product_name')->label(__('Product'))->weight('semibold'),
                    TextEntry::make('option_label')->label(__('Size or option')),
                    TextEntry::make('quantity')->label(__('Quantity')),
                    TextEntry::make('line_total_minor')->label(__('Item value'))
                        ->state(fn (OrderItem $i) => Money::format($i->line_total_minor, $i->order->currency)),
                ]),
            ]),
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('Order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Orders');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopOrders::route('/'),
            'view' => ViewShopOrder::route('/{record}'),
        ];
    }
}
