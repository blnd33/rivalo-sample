<?php

namespace App\Filament\Seller\Resources\Orders\Pages;

use App\Enums\Fulfillment;
use App\Enums\OrderStatus;
use App\Filament\Concerns\HandlesDomainRules;
use App\Filament\Seller\Resources\Orders\ShopOrderResource;
use App\Services\OrderService;
use App\Support\Money;
use App\Support\SellerContext;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** One order the shop hands over: the shop's own steps, each recorded through OrderService. */
class ViewShopOrder extends ViewRecord
{
    use HandlesDomainRules;

    protected static string $resource = ShopOrderResource::class;

    public function getTitle(): string
    {
        return __('Order :number', ['number' => $this->record->number]);
    }

    private function orders(): OrderService
    {
        return app(OrderService::class);
    }

    private function done(string $title): void
    {
        Notification::make()->success()->title($title)->send();
        $this->record->refresh();
    }

    private function is(OrderStatus ...$statuses): bool
    {
        return SellerContext::canWrite() && in_array($this->record->status, $statuses, true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('whatsapp')->label(__('Message on WhatsApp'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
                ->visible(fn () => $this->record->status->isOpen() && filled($this->record->recipient_phone))
                ->url(fn () => 'https://wa.me/'.preg_replace('/\D+/', '', (string) $this->record->recipient_phone)
                    .'?text='.rawurlencode(__('Hello, this is :shop about your RIVALO order :number.', ['shop' => SellerContext::current()?->name, 'number' => $this->record->number])))
                ->openUrlInNewTab(),
            Action::make('confirm')->label(__('Confirm order'))->icon(Heroicon::OutlinedCheck)
                ->visible(fn () => $this->is(OrderStatus::Placed))
                ->modalDescription(__('Confirm that you have the items and will hand them over.'))
                ->requiresConfirmation()
                ->action(function () {
                    self::attempt(fn () => $this->orders()->confirm($this->record, auth()->user()));
                    $this->done(__('Order confirmed'));
                }),
            Action::make('ready')->label(__('Ready for pickup'))->icon(Heroicon::OutlinedArchiveBox)
                ->visible(fn () => $this->is(OrderStatus::Confirmed) && $this->record->fulfillment === Fulfillment::Pickup)
                ->modalDescription(__('The customer gets a message that the order is ready to collect.'))
                ->requiresConfirmation()
                ->action(function () {
                    self::attempt(fn () => $this->orders()->markReady($this->record, auth()->user()));
                    $this->done(__('Customer notified'));
                }),
            Action::make('outForDelivery')->label(__('Out for delivery'))->icon(Heroicon::OutlinedTruck)
                ->visible(fn () => $this->is(OrderStatus::Confirmed) && $this->record->fulfillment === Fulfillment::Delivery)
                ->modalDescription(__('The customer gets a message that the order is on its way.'))
                ->requiresConfirmation()
                ->action(function () {
                    self::attempt(fn () => $this->orders()->markOutForDelivery($this->record, auth()->user()));
                    $this->done(__('Customer notified'));
                }),
            Action::make('complete')->label(__('Handed over and paid'))->icon(Heroicon::OutlinedBanknotes)->color('success')
                ->visible(fn () => $this->is(OrderStatus::Ready, OrderStatus::OutForDelivery))
                ->modalDescription(fn () => __('Confirm that the customer has the items and you received :amount in cash. RIVALO\'s commission on this order is added to your statement.', ['amount' => Money::format($this->record->total_minor, $this->record->currency)]))
                ->requiresConfirmation()
                ->action(function () {
                    self::attempt(fn () => $this->orders()->complete($this->record, auth()->user()));
                    $this->done(__('Order completed'));
                }),
            Action::make('cancel')->label(__('Cancel order'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                ->visible(fn () => $this->is(OrderStatus::Placed, OrderStatus::Confirmed, OrderStatus::Ready, OrderStatus::OutForDelivery))
                ->modalDescription(__('The items go back into your stock and the customer is told the reason.'))
                ->schema([Textarea::make('reason')->label(__('Reason (shown to the customer)'))->required()->minLength(3)->maxLength(500)])
                ->action(function (array $data) {
                    self::attempt(fn () => $this->orders()->cancel($this->record, auth()->user(), $data['reason']));
                    $this->done(__('Order cancelled'));
                }),
        ];
    }
}
