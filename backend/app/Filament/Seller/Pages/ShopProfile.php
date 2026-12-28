<?php

namespace App\Filament\Seller\Pages;

use App\Filament\Concerns\HandlesDomainRules;
use App\Models\Seller;
use App\Services\SellerService;
use App\Services\StoreService;
use App\Support\Audit;
use App\Support\ImageSanitizer;
use App\Support\Money;
use App\Support\SellerContext;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The shop's public description and logo, private contact details for RIVALO staff and, for a
 * shop that delivers its own orders, how it hands them over (shown to customers). The shop name,
 * commission, subscription and agreement are set by RIVALO (ask staff to change them).
 */
class ShopProfile extends Page
{
    use HandlesDomainRules;

    protected string $view = 'filament.seller.shop-profile';

    protected static ?string $slug = 'shop-profile';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return SellerContext::isOwner();
    }

    public static function getNavigationLabel(): string
    {
        return __('Shop profile');
    }

    public function getTitle(): string
    {
        return __('Shop profile');
    }

    private function seller(): Seller
    {
        $seller = SellerContext::current();
        abort_unless($seller, 403);

        return $seller;
    }

    public function mount(): void
    {
        $s = $this->seller();
        $this->form->fill([
            'bio_translations' => $s->bio_translations ?? [],
            'logo_path' => $s->logo_path,
            'cover_path' => $s->cover_path,
            'contact_phone' => $s->contact_phone,
            'contact_email' => $s->contact_email,
            'business_address' => $s->business_address,
            'handover' => $s->only(['whatsapp_phone', 'offers_pickup', 'pickup_address', 'pickup_hours', 'offers_delivery', 'delivery_area', 'delivery_fee_minor', 'delivery_estimate']),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $s = $this->seller();
        $bio = fn (string $locale, string $label) => Tab::make($label)->schema([
            Textarea::make("bio_translations.{$locale}")->hiddenLabel()->rows(4)->maxLength(600)
                ->extraInputAttributes(['dir' => $locale === 'ar' ? 'rtl' : 'ltr']),
        ]);

        return $schema->statePath('data')->disabled(! SellerContext::canManageShop())->components([
            Section::make(__('Set by RIVALO'))->columns(3)->schema([
                TextEntry::make('name')->label(__('Shop name'))->state($s->name),
                TextEntry::make('commission')->label(__('Commission'))->state($s->commissionLabel()),
                TextEntry::make('agreement')->label(__('Agreement'))->state($s->agreement_reference),
                TextEntry::make('fulfilment')->label(__('Orders'))->state($s->fulfilment->label()),
                TextEntry::make('subscription')->label(__('Monthly subscription'))
                    ->state($s->subscription_fee_minor ? Money::format($s->subscription_fee_minor, StoreService::currency()).' · '.__('from :month', ['month' => $s->subscription_starts_on?->format('M Y')]) : __('None')),
            ])->description(__('To change these, contact RIVALO.')),
            Section::make(__('How you hand orders over'))->columns(2)->visible($s->deliversOwnOrders())
                ->description(__('Customers see these details. You take orders once pickup or delivery is set up.'))
                ->schema([
                    TextInput::make('handover.whatsapp_phone')->label(__('WhatsApp number'))->tel()->maxLength(20)->columnSpanFull()
                        ->helperText(__('With the country code, for example +964 750 123 4567. Customers can send you their order on WhatsApp.')),
                    Toggle::make('handover.offers_pickup')->label(__('Customers can pick up at the shop'))->live()->columnSpanFull(),
                    TextInput::make('handover.pickup_address')->label(__('Pickup address'))->maxLength(255)
                        ->visible(fn ($get) => (bool) $get('handover.offers_pickup'))->required(fn ($get) => (bool) $get('handover.offers_pickup')),
                    TextInput::make('handover.pickup_hours')->label(__('Opening hours'))->maxLength(120)
                        ->visible(fn ($get) => (bool) $get('handover.offers_pickup')),
                    Toggle::make('handover.offers_delivery')->label(__('You deliver'))->live()->columnSpanFull(),
                    TextInput::make('handover.delivery_area')->label(__('Areas you deliver to'))->maxLength(160)
                        ->visible(fn ($get) => (bool) $get('handover.offers_delivery'))->required(fn ($get) => (bool) $get('handover.offers_delivery')),
                    TextInput::make('handover.delivery_fee_minor')->label(__('Delivery fee'))->integer()->minValue(0)->suffix(StoreService::currency())
                        ->helperText(__('Paid to you by the customer. Enter 0 for free delivery.'))
                        ->visible(fn ($get) => (bool) $get('handover.offers_delivery'))->required(fn ($get) => (bool) $get('handover.offers_delivery')),
                    TextInput::make('handover.delivery_estimate')->label(__('Delivery time'))->maxLength(60)->placeholder(__('For example: same day'))
                        ->visible(fn ($get) => (bool) $get('handover.offers_delivery')),
                ]),
            Section::make(__('Shown in the app'))->schema([
                FileUpload::make('logo_path')->label(__('Logo'))->image()->avatar()->disk('public')->directory('sellers')->maxSize(4096)
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file) {
                        $clean = ImageSanitizer::reencode($file, 800);
                        $path = 'sellers/'.Str::uuid().'.'.($clean === null ? $file->extension() : 'jpg');
                        Storage::disk('public')->put($path, $clean ?? $file->get());

                        return $path;
                    })
                    ->helperText(__('Use only images you own.')),
                FileUpload::make('cover_path')->label(__('Cover photo'))->image()->disk('public')->directory('sellers')->maxSize(6144)
                    ->imageAspectRatio('2:1')->automaticallyCropImagesToAspectRatio()
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'sellers', 1600))
                    ->helperText(__('A wide photo of your shop or products, shown at the top of your shop page. Use only images you own.')),
                Tabs::make('bio')->label(__('About your shop'))->tabs([
                    $bio('en', 'English'),
                    $bio('ar', 'العربية'),
                    $bio('kmr', 'Kurdî (Badînî)'),
                ]),
            ]),
            Section::make(__('For RIVALO staff only'))->columns(2)->description(__('Never shown to customers.'))->schema([
                TextInput::make('contact_phone')->label(__('Phone'))->tel()->maxLength(32),
                TextInput::make('contact_email')->label(__('Email'))->email()->maxLength(160),
                TextInput::make('business_address')->label(__('Business address'))->maxLength(255)->columnSpanFull(),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(SellerContext::canManageShop(), 403);
        $seller = Seller::whereKey($this->seller()->id)->firstOrFail();
        $data = $this->form->getState();
        $oldFiles = $seller->only(['logo_path', 'cover_path']);
        $seller->update([
            'bio_translations' => array_filter($data['bio_translations'] ?? [], 'filled') ?: null,
            'logo_path' => $data['logo_path'] ?? null,
            'cover_path' => $data['cover_path'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'business_address' => $data['business_address'] ?? null,
        ]);
        if ($seller->deliversOwnOrders()) {
            self::attempt(fn () => app(SellerService::class)->updateHandover($seller, auth()->user(), $data['handover'] ?? []));
        }
        foreach ($oldFiles as $field => $old) {
            if ($old && $old !== $seller->{$field}) {
                Storage::disk('public')->delete($old);
            }
        }
        Audit::record('seller.profile_updated', $seller);
        Notification::make()->success()->title(__('Saved'))->send();
    }
}
