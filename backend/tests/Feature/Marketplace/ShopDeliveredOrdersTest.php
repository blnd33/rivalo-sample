<?php

namespace Tests\Feature\Marketplace;

use App\Enums\OrderStatus;
use App\Enums\PayoutMethod;
use App\Enums\RoleName;
use App\Enums\SellerFulfilment;
use App\Exceptions\DomainRuleException;
use App\Filament\Seller\Pages\ShopProfile;
use App\Filament\Seller\Resources\Listings\Pages\EditListing;
use App\Filament\Seller\Resources\Listings\RelationManagers\SizesRelationManager;
use App\Filament\Seller\Resources\Orders\Pages\ListShopOrders;
use App\Filament\Seller\Resources\Orders\Pages\ViewShopOrder;
use App\Filament\Seller\Resources\Sales\SaleResource;
use App\Models\CartItem;
use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\InventoryService;
use App\Services\ListingService;
use App\Services\OrderService;
use App\Services\SellerLedgerService;
use App\Services\SellerService;
use App\Services\StoreService;
use App\Support\FeatureFlags;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Shops that deliver their own orders (D22, December 2026): checkout one shop at a time, the
 * customer agrees to share their details, the shop handles the order in the Seller Hub and owes
 * RIVALO a commission per completed sale and an optional monthly subscription.
 */
class ShopDeliveredOrdersTest extends TestCase
{
    private User $manager;

    private User $finance;

    private PickupLocation $pickup;

    protected function setUp(): void
    {
        parent::setUp();
        FeatureFlag::whereIn('key', [FeatureFlags::STORE, FeatureFlags::MARKETPLACE])->update(['enabled' => true]);
        FeatureFlags::flush();
        $this->manager = $this->withMfa($this->staff(RoleName::StoreManager));
        $this->finance = $this->withMfa($this->staff(RoleName::SuperAdmin));
        $this->pickup = PickupLocation::create(['name' => 'Venue desk', 'address' => 'Main street 1']);
    }

    private function withMfa(User $user): User
    {
        $user->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

        return $user;
    }

    private function expectRule(string $code, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Expected domain rule [{$code}].");
        } catch (DomainRuleException $e) {
            $this->assertSame($code, $e->errorCode, $e->getMessage());
        }
    }

    private const HANDOVER = [
        'whatsapp_phone' => '+964 750 123 4567',
        'offers_pickup' => true, 'pickup_address' => 'Shop street 5, Duhok', 'pickup_hours' => 'Daily 10–21',
        'offers_delivery' => true, 'delivery_area' => 'Duhok city', 'delivery_fee_minor' => 3000, 'delivery_estimate' => 'Same day',
    ];

    /** A shop that delivers its own orders, with pickup and delivery set up unless $handover is false. */
    private function shop(string $name = 'Padel Point', int $bps = 1000, bool $handover = true, array $terms = []): Seller
    {
        $owner = $this->player();
        $application = app(SellerService::class)->apply($owner, [
            'business_name' => $name, 'contact_phone' => '+964 750 000 0000', 'city' => 'Duhok',
            'categories' => ['equipment'], 'description' => 'Padel grips, balls and bags for local players.',
        ]);
        $seller = app(SellerService::class)->approve($application, $this->manager, $terms + [
            'name' => $name, 'commission_bps' => $bps, 'agreement_reference' => 'AGR-2026-09',
            'verification_note' => 'Saw the business registration.', 'identity_checked' => true,
        ]);
        if ($handover) {
            $seller = app(SellerService::class)->updateHandover($seller, $owner, self::HANDOVER);
        }

        return $seller;
    }

    private function listing(?Seller $seller, int $price = 10000, int $stock = 5): ProductVariant
    {
        $product = Product::create([
            'seller_id' => $seller?->id, 'slug' => 'p-'.uniqid(), 'name_translations' => ['en' => $seller ? 'Overgrip' : 'RIVALO cap'],
            'category' => 'equipment', 'price_minor' => $price, 'currency' => StoreService::currency(), 'status' => $seller ? 'draft' : 'active',
        ]);
        ProductImage::create(['product_id' => $product->id, 'path' => 'products/test.jpg']);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'S-'.uniqid(), 'option_label' => 'One size']);
        if ($seller) {
            app(ListingService::class)->submit($product, $seller->user);
            app(ListingService::class)->approve($product, $this->manager);
            if ($seller->deliversOwnOrders()) {
                app(InventoryService::class)->setCountByShop($variant, $seller->user, $stock);
            } else {
                app(InventoryService::class)->restock($variant, $this->manager, $stock);
            }
        } else {
            app(InventoryService::class)->restock($variant, $this->manager, $stock);
        }

        return $variant->fresh();
    }

    private function checkoutData(Seller $shop, array $extra = []): array
    {
        return $extra + ['shop' => $shop->slug, 'fulfillment' => 'delivery', 'recipient_name' => 'Customer Person',
            'recipient_phone' => '+964 751 000 1111', 'delivery_address' => 'Malta, street 12, house 4', 'share_contact' => true];
    }

    private function shopOrder(User $buyer, ProductVariant $v, Seller $shop, int $qty = 1, array $extra = []): Order
    {
        app(StoreService::class)->setQuantity($buyer, $v, $qty);

        return app(StoreService::class)->checkout($buyer, $this->checkoutData($shop, $extra));
    }

    private function enterHub(Seller $seller): void
    {
        Filament::setCurrentPanel(Filament::getPanel('seller'));
        $this->actingAs($this->withMfa($seller->user));
    }

    public function test_a_shop_sells_only_once_it_can_hand_orders_over_and_customers_see_how(): void
    {
        $shop = $this->shop(handover: false, terms: ['subscription_fee_minor' => 50000, 'subscription_starts_on' => '2026-12-01']);
        $this->assertSame(SellerFulfilment::Shop, $shop->fulfilment);
        $product = $this->listing($shop)->product;
        $this->assertFalse($product->fresh()->isOnSale());
        $this->getJson("/api/v1/store/products/{$product->slug}")->assertNotFound();

        $this->expectRule('pickup_address_required', fn () => app(SellerService::class)->updateHandover($shop, $shop->user, ['offers_pickup' => true]));
        $this->expectRule('invalid_whatsapp', fn () => app(SellerService::class)->updateHandover($shop, $shop->user, ['whatsapp_phone' => '12']));
        $this->expectRule('forbidden', fn () => app(SellerService::class)->updateHandover($shop, $this->player(), self::HANDOVER));
        app(SellerService::class)->updateHandover($shop, $shop->user, self::HANDOVER);

        $this->assertTrue($product->fresh()->isOnSale());
        $json = $this->getJson("/api/v1/store/sellers/{$shop->slug}")->assertOk()
            ->assertJsonPath('data.seller.delivers_own_orders', true)
            ->assertJsonPath('data.seller.handover.pickup.address', 'Shop street 5, Duhok')
            ->assertJsonPath('data.seller.handover.delivery.fee_minor', 3000)
            ->assertJsonPath('data.seller.handover.whatsapp', true)
            ->getContent();
        foreach (['commission', 'subscription', '50000', 'AGR-2026', '+964 750 123 4567', '9647501234567'] as $private) {
            $this->assertStringNotContainsString($private, $json);
        }
    }

    public function test_checkout_is_one_shop_at_a_time_and_needs_the_customer_to_share_their_details(): void
    {
        $shop = $this->shop();
        $shopVariant = $this->listing($shop, 6000);
        $ownVariant = $this->listing(null, 20000);
        $buyer = $this->player();
        $store = app(StoreService::class);
        $store->setQuantity($buyer, $shopVariant, 2);
        $store->setQuantity($buyer, $ownVariant, 1);

        $bag = $store->bag($buyer);
        $this->assertCount(2, $bag['groups']);
        $this->assertNull($bag['groups'][0]['shop']);
        $this->assertSame([$shop->slug, 12000], [$bag['groups'][1]['shop']['slug'], $bag['groups'][1]['subtotal_minor']]);

        $this->actingAs($buyer, 'sanctum')->postJson('/api/v1/orders', ['fulfillment' => 'pickup', 'pickup_location_id' => $this->pickup->id])
            ->assertStatus(422)->assertJsonPath('code', 'choose_shop');
        $this->expectRule('contact_consent_required', fn () => $store->checkout($buyer, $this->checkoutData($shop, ['share_contact' => false])));
        $this->expectRule('contact_details_required', fn () => $store->checkout($buyer, $this->checkoutData($shop, ['fulfillment' => 'pickup', 'recipient_phone' => ''])));
        // RIVALO's pickup points and delivery areas are not the shop's.
        $this->expectRule('delivery_unavailable', fn () => $store->checkout($buyer, ['fulfillment' => 'delivery', 'shop' => null, 'delivery_zone_id' => 999]));

        $res = $this->actingAs($buyer, 'sanctum')->postJson('/api/v1/orders', $this->checkoutData($shop, ['expected_total_minor' => 15000]))
            ->assertCreated()
            ->assertJsonPath('data.shop.slug', $shop->slug)
            ->assertJsonPath('data.delivery.zone', 'Duhok city')
            ->assertJsonPath('data.delivery_fee_minor', 3000)
            ->assertJsonPath('data.total_minor', 15000)
            ->assertJsonPath('data.channel', 'app');
        $order = Order::where('number', $res->json('data.number'))->sole();
        $this->assertSame($shop->id, $order->seller_id);
        $this->assertNotNull($order->contact_shared_at);
        $whatsapp = $res->json('data.shop.whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/9647501234567?text=', $whatsapp);
        $this->assertStringContainsString($order->number, rawurldecode($whatsapp));

        // RIVALO's own item stays in the bag for its own checkout.
        $this->assertSame([$ownVariant->id], CartItem::where('user_id', $buyer->id)->pluck('product_variant_id')->all());
        $this->assertSame(3, $shopVariant->fresh()->stock);
        $this->assertTrue(UserNotification::where('user_id', $shop->user_id)->where('type', 'shop_order_placed')->exists());
        $rivalo = $store->checkout($buyer, ['fulfillment' => 'pickup', 'pickup_location_id' => $this->pickup->id]);
        $this->assertNull($rivalo->seller_id);
    }

    public function test_the_shop_handles_its_own_orders_and_completing_one_adds_rivalos_commission(): void
    {
        $shop = $this->shop(bps: 1250);
        $other = $this->shop('Cue Corner');
        $buyer = $this->player();
        $order = $this->shopOrder($buyer, $this->listing($shop, 8000), $shop, 2);
        $orders = app(OrderService::class);

        $this->expectRule('forbidden', fn () => $orders->confirm($order, $other->user));
        $this->expectRule('forbidden', fn () => $orders->confirm($order, $buyer));
        $orders->confirm($order, $shop->user);
        $orders->markOutForDelivery($order, $shop->user);
        $orders->complete($order, $shop->user);

        $order->refresh();
        $this->assertSame([OrderStatus::Completed, 'paid', 19000], [$order->status, $order->payment_status->value, $order->amount_paid_minor]);
        // 12.5 % of the items (16,000), not of the shop's own delivery fee.
        $entry = SellerLedgerEntry::where('seller_id', $shop->id)->sole();
        $this->assertSame(['commission', 16000, 2000, -2000], [$entry->type->value, $entry->gross_minor, $entry->commission_minor, $entry->amount_minor]);
        $this->assertSame(-2000, $shop->fresh()->balance());
        $this->expectRule('shop_handles_refunds', fn () => $orders->refund($order, $this->manager, 1000, 'Customer changed mind'));

        // A cancellation by the customer returns the stock and tells the shop; by the shop, tells the customer.
        $second = $this->shopOrder($buyer, $this->listing($shop), $shop);
        app(StoreService::class)->cancelByCustomer($second, $buyer);
        $this->assertTrue(UserNotification::where('user_id', $shop->user_id)->where('type', 'shop_order_cancelled')->exists());
        $third = $this->shopOrder($buyer, $this->listing($shop), $shop, extra: ['fulfillment' => 'pickup']);
        $this->assertSame('Shop street 5, Duhok', $third->pickup_address);
        $orders->cancel($third, $shop->user, 'Out of stock after all');
        $this->assertSame('shop', $third->fresh()->cancelled_by);
        $this->assertSame(-2000, $shop->fresh()->balance());

        // A paused shop can no longer move its orders on; staff still can.
        $fourth = $this->shopOrder($buyer, $this->listing($shop), $shop);
        app(SellerService::class)->suspend($shop, $this->manager, 'Paused for review');
        $this->expectRule('forbidden', fn () => $orders->confirm($fourth, $shop->user));
        $orders->confirm($fourth, $this->manager);
    }

    public function test_subscriptions_are_charged_once_a_month_and_shops_pay_what_they_owe(): void
    {
        Carbon::setTestNow('2026-12-16 09:00');
        $shop = $this->shop(terms: ['subscription_fee_minor' => 50000, 'subscription_starts_on' => '2026-12-10']);
        $later = $this->shop('Later Shop', terms: ['subscription_fee_minor' => 40000, 'subscription_starts_on' => '2027-02-01']);
        $none = $this->shop('Free Shop');
        $this->assertSame('2026-12-01', $shop->subscription_starts_on->toDateString());
        $ledger = app(SellerLedgerService::class);

        $this->artisan('rivalo:charge-seller-subscriptions')->assertSuccessful();
        $this->assertSame(1, $ledger->chargeSubscriptions(now()) + 1); // a second run charges nobody
        $this->assertSame(-50000, $shop->fresh()->balance());
        $this->assertSame([0, 0], [$later->fresh()->balance(), $none->fresh()->balance()]);
        $this->assertTrue(UserNotification::where('user_id', $shop->user_id)->where('type', 'seller_subscription_charged')->exists());

        app(SellerService::class)->suspend($shop, $this->manager, 'Unpaid fees');
        $this->assertSame(0, $ledger->chargeSubscriptions(Carbon::parse('2027-01-05')));

        $this->expectRule('forbidden', fn () => $ledger->recordShopPayment($shop, $this->manager, 10000, PayoutMethod::Cash, null, now()));
        $this->expectRule('payment_exceeds_balance', fn () => $ledger->recordShopPayment($shop, $this->finance, 60000, PayoutMethod::Cash, null, now()));
        $ledger->recordShopPayment($shop, $this->finance, 50000, PayoutMethod::BankTransfer, 'TRX-1', now());
        $this->assertSame(0, $shop->fresh()->balance());
        $this->assertSame(['subscriptions' => 50000, 'received' => 50000], array_intersect_key($ledger->summary($shop->fresh()), ['subscriptions' => 0, 'received' => 0]));

        app(SellerService::class)->changeSubscription($later, $this->manager, null, null, 'AGR-2027-01');
        $this->assertNull($later->fresh()->subscription_fee_minor);
        Carbon::setTestNow();
    }

    public function test_switching_who_hands_orders_over_waits_for_open_orders_and_held_stock(): void
    {
        $shop = $this->shop(terms: ['fulfilment' => 'rivalo']);
        $variant = $this->listing($shop);
        $sellers = app(SellerService::class);

        $this->expectRule('stock_at_rivalo', fn () => $sellers->changeFulfilment($shop, $this->manager, SellerFulfilment::Shop, 'AGR-2'));
        app(InventoryService::class)->returnToSeller($variant, $this->manager, 5);
        $this->expectRule('forbidden', fn () => app(InventoryService::class)->setCountByShop($variant, $shop->user, 3));
        $sellers->changeFulfilment($shop, $this->manager, SellerFulfilment::Shop, 'AGR-2');
        app(InventoryService::class)->setCountByShop($variant, $shop->user, 3);

        $this->shopOrder($this->player(), $variant->fresh(), $shop->fresh());
        $this->expectRule('open_orders', fn () => $sellers->changeFulfilment($shop, $this->manager, SellerFulfilment::Rivalo, 'AGR-3'));
    }

    public function test_the_seller_hub_shows_the_shop_its_orders_with_the_customers_details(): void
    {
        $shop = $this->shop();
        $other = $this->shop('Cue Corner');
        $buyer = $this->player();
        $variant = $this->listing($shop);
        $order = $this->shopOrder($buyer, $variant, $shop);
        $this->shopOrder($buyer, $this->listing($other), $other);

        $this->enterHub($shop);
        $this->assertFalse(SaleResource::canAccess());
        Livewire::test(ListShopOrders::class)->assertCountTableRecords(1)
            ->assertSee('Customer Person')->assertSee('+964 751 000 1111')->assertSee($order->number);
        Livewire::test(ViewShopOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('Malta, street 12, house 4')
            ->callAction('confirm')->assertHasNoActionErrors()
            ->callAction('outForDelivery')->assertHasNoActionErrors()
            ->callAction('complete')->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->get('/seller/orders/'.Order::where('seller_id', $other->id)->value('number'))->assertNotFound();

        // The shop keeps its own stock and its pickup and delivery details.
        Livewire::test(SizesRelationManager::class, ['ownerRecord' => $variant->product, 'pageClass' => EditListing::class])
            ->callTableAction('setStock', $variant, ['stock' => 9])->assertHasNoTableActionErrors();
        $this->assertSame(9, $variant->fresh()->stock);
        Livewire::test(ShopProfile::class)
            ->fillForm(['handover.offers_delivery' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertFalse($shop->fresh()->offers_delivery);
        $this->assertTrue($shop->fresh()->takesOrders());
    }
}
