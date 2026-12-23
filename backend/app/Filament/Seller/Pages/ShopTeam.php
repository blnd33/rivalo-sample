<?php

namespace App\Filament\Seller\Pages;

use App\Filament\Concerns\HandlesDomainRules;
use App\Models\SellerStaff;
use App\Services\SellerStaffService;
use App\Support\SellerContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * The shop owner's team: people who help with orders and stock in the Seller Hub. Staff sign in
 * with their own RIVALO account; they never see money and cannot change listings or the shop.
 */
class ShopTeam extends Page
{
    use HandlesDomainRules;

    protected string $view = 'filament.seller.shop-team';

    protected static ?string $slug = 'team';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return SellerContext::isOwner();
    }

    public static function getNavigationLabel(): string
    {
        return __('Team');
    }

    public function getTitle(): string
    {
        return __('Team');
    }

    public function getSubheading(): ?string
    {
        return __('People who help with orders and stock. They sign in with their own RIVALO account and never see money, sales or your statement.');
    }

    /** @return Collection<int, SellerStaff> */
    public function staff(): Collection
    {
        return SellerStaff::where('seller_id', SellerContext::id() ?? 0)->with('user:id,username,display_name,email')->orderBy('created_at')->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')
                ->label(__('Add staff'))
                ->icon(Heroicon::OutlinedUserPlus)
                ->visible(fn () => SellerContext::canManageShop())
                ->modalDescription(__('They need a RIVALO account with a verified email. They will get a message in their inbox.'))
                ->schema([
                    TextInput::make('login')->label(__('Username or email'))->required()->maxLength(190)->autocomplete(false),
                ])
                ->action(function (array $data) {
                    self::attempt(fn () => app(SellerStaffService::class)->add(SellerContext::current(), auth()->user(), $data['login']));
                    Notification::make()->success()->title(__('Staff added'))->send();
                }),
        ];
    }

    public function removeAction(): Action
    {
        return Action::make('remove')
            ->label(__('Remove'))
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(__('Remove from your team?'))
            ->modalDescription(__('They lose access to your shop in the Seller Hub right away.'))
            ->visible(fn () => SellerContext::canManageShop())
            ->action(function (array $arguments) {
                $staff = SellerStaff::where('seller_id', SellerContext::id() ?? 0)->findOrFail($arguments['staff'] ?? 0);
                self::attempt(fn () => app(SellerStaffService::class)->remove($staff, auth()->user()));
                Notification::make()->success()->title(__('Removed from your team'))->send();
            });
    }
}
