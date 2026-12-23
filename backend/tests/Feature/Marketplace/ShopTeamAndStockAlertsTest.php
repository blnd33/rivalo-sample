<?php

namespace Tests\Feature\Marketplace;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Seller\Pages\ShopProfile;
use App\Filament\Seller\Pages\ShopTeam;
use App\Filament\Seller\Resources\Orders\Pages\ListShopOrders;
use App\Filament\Seller\Resources\Sales\SaleResource;
use App\Filament\Seller\Resources\Statement\Pages\ListStatement;
use App\Filament\Seller\Resources\Statement\StatementResource;
use App\Filament\Widgets\PlayersPerSportChart;
use App\Filament\Widgets\RegistrationsChart;
use App\Filament\Widgets\StoreSalesChart;
use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerStaff;
use App\Models\StockAlert;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\InventoryService;
use App\Services\ListingService;
use App\Services\OrderService;
use App\Services\SellerService;
use App\Services\SellerStaffService;
use App\Services\StockAlertService;
use App\Services\StoreService;
use App\Support\Exports;
use App\Support\FeatureFlags;
use App\Support\SellerContext;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Shop staff (several logins per shop), low-stock messages for shops, "Tell me when it's back"
 * for customers, and the admin dashboard charts.
 */
class ShopTeamAndStockAlertsTest extends TestCase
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

    private function inbox(User $user, string $type): int
    {
        return UserNotification::where('user_id', $user->id)->where('type', $type)->count();
    }

    // ---------------------------------------------------------------- Shop staff

    public function test_a_shop_owner_adds_staff_who_handle_orders_and_stock_but_never_money(): void
    {
        $shop = $this->shop();
        $variant = $this->listing($shop, stock: 10);
        $helper = $this->player(['username' => 'shop_helper', 'email' => 'helper@example.test']);

        // Only the owner of an open shop adds staff; the person needs a verified, free account.
        $this->expectRule('forbidden', fn () => app(SellerStaffService::class)->add($shop, $helper, 'shop_helper'));
        $this->expectRule('staff_not_found', fn () => app(SellerStaffService::class)->add($shop, $shop->user, 'nobody_here'));
        $this->expectRule('staff_is_owner', fn () => app(SellerStaffService::class)->add($shop, $shop->user, $shop->user->username));
        $this->expectRule('staff_unverified', fn () => app(SellerStaffService::class)->add($shop, $shop->user, $this->player(['email_verified_at' => null])->username));
        $other = $this->shop('Other Shop');
        $this->expectRule('staff_owns_shop', fn () => app(SellerStaffService::class)->add($shop, $shop->user, $other->user->username));

        $staff = app(SellerStaffService::class)->add($shop, $shop->user, 'HELPER@example.test');
        $this->assertSame([(int) $shop->user_id, $helper->id], $shop->fresh()->teamUserIds());
        $this->assertSame(1, $this->inbox($helper, 'shop_staff_added'));
        $this->expectRule('staff_taken', fn () => app(SellerStaffService::class)->add($other, $other->user, 'shop_helper'));

        // Staff sign in to the Seller Hub (not the admin panel) and see this shop.
        $this->assertTrue($helper->fresh()->canAccessPanel(Filament::getPanel('seller')));
        $this->assertFalse($helper->fresh()->canAccessPanel(Filament::getPanel('admin')));
        Filament::setCurrentPanel(Filament::getPanel('seller'));
        $this->actingAs($this->withMfa($helper));
        $this->assertSame($shop->id, SellerContext::id());
        $this->assertFalse(SellerContext::isOwner());
        $this->assertTrue(SellerContext::canWrite());
        $this->assertFalse(SellerContext::canManageShop());

        // Money, listings, shop profile and the team are the owner's.
        $this->assertFalse(StatementResource::canAccess());
        $this->assertFalse(SaleResource::canAccess());
        $this->assertFalse(ShopProfile::canAccess());
        $this->assertFalse(ShopTeam::canAccess());
        $this->assertFalse($helper->can('create', Product::class));
        $this->assertFalse($helper->can('update', $variant->product));
        $this->get('/seller/statement')->assertForbidden();

        // Orders and stock are shared work; new orders reach staff too.
        $buyer = $this->player();
        $order = $this->shopOrder($buyer, $variant, $shop);
        $this->assertSame(1, $this->inbox($helper, 'shop_order_placed'));
        app(OrderService::class)->confirm($order, $helper);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        app(InventoryService::class)->setCountByShop($variant->fresh(), $helper, 7);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->get('/seller/team')->assertForbidden();

        // Removing staff ends their access straight away.
        $this->actingAs($this->withMfa($shop->user));
        $this->assertTrue(ShopTeam::canAccess());
        Livewire::test(ShopTeam::class)->assertSee('shop_helper')->callAction('remove', arguments: ['staff' => $staff->id]);
        $this->assertFalse(SellerStaff::where('user_id', $helper->id)->exists());
        $this->assertFalse($helper->fresh()->canAccessPanel(Filament::getPanel('seller')));
        $this->assertSame(1, $this->inbox($helper, 'shop_staff_removed'));
        $this->expectRule('forbidden', fn () => app(InventoryService::class)->setCountByShop($variant->fresh(), $helper, 3));
    }

    public function test_the_owner_adds_staff_from_the_team_page(): void
    {
        $shop = $this->shop();
        $helper = $this->player(['username' => 'counter_staff']);
        $this->enterHub($shop);

        Livewire::test(ShopTeam::class)
            ->callAction('add', data: ['login' => '@counter_staff'])
            ->assertHasNoActionErrors()
            ->assertSee('counter_staff');
        $this->assertTrue(SellerStaff::where('seller_id', $shop->id)->where('user_id', $helper->id)->exists());
    }

    // ---------------------------------------------------------------- Stock messages

    public function test_shops_hear_when_a_size_runs_low_or_sells_out_once_per_crossing(): void
    {
        $shop = $this->shop();
        $helper = $this->player();
        app(SellerStaffService::class)->add($shop, $shop->user, $helper->username);
        $variant = $this->listing($shop, stock: 10);

        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 5);
        $this->assertSame(0, $this->inbox($shop->user, 'shop_stock_low'));
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 3);
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 2);
        $this->assertSame(1, $this->inbox($shop->user, 'shop_stock_low'));
        $this->assertSame(1, $this->inbox($helper, 'shop_stock_low'));

        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 0);
        $this->assertSame(1, $this->inbox($shop->user, 'shop_stock_out'));

        // Back above the line, then low again: a new message.
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 8);
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 1);
        $this->assertSame(2, $this->inbox($shop->user, 'shop_stock_low'));
    }

    public function test_customers_can_ask_to_be_told_when_a_sold_out_size_is_back(): void
    {
        $shop = $this->shop();
        $variant = $this->listing($shop, stock: 2);
        $product = $variant->product;
        $customer = $this->player();

        // Only sold-out sizes.
        $this->expectRule('in_stock', fn () => app(StockAlertService::class)->request($variant, $customer));
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 0);

        $this->get("/store/p/{$product->slug}")->assertOk()->assertSee('Sign in to get a message');
        $this->actingAs($customer, 'player')->post("/store/alerts/{$variant->id}")->assertRedirect()->assertSessionHas('stock_alert');
        $this->actingAs($customer, 'player')->post("/store/alerts/{$variant->id}")->assertRedirect(); // asking twice is fine
        $this->assertSame(1, StockAlert::where('user_id', $customer->id)->count());
        $this->actingAs($customer, 'player')->get("/store/p/{$product->slug}")->assertOk()->assertSee('We’ll tell you');

        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 4);
        $this->assertSame(1, $this->inbox($customer, 'back_in_stock'));
        $message = UserNotification::where('user_id', $customer->id)->where('type', 'back_in_stock')->first();
        $this->assertSame(['product', $product->slug], [$message->link_kind, $message->link_ref]);
        $this->assertNotNull(StockAlert::where('user_id', $customer->id)->value('notified_at'));

        // Answered once: selling out and coming back again sends nothing new unless asked again.
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 0);
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 3);
        $this->assertSame(1, $this->inbox($customer, 'back_in_stock'));

        // Cancelling a request.
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 0);
        $this->actingAs($customer, 'player')->post("/store/alerts/{$variant->id}");
        $this->actingAs($customer, 'player')->delete("/store/alerts/{$variant->id}")->assertRedirect();
        app(InventoryService::class)->setCountByShop($variant->fresh(), $shop->user, 3);
        $this->assertSame(1, $this->inbox($customer, 'back_in_stock'));
    }

    // ---------------------------------------------------------------- Dashboard charts

    public function test_the_dashboard_shows_charts_and_store_sales_only_to_store_staff(): void
    {
        $shop = $this->shop();
        $variant = $this->listing($shop, stock: 5);
        $order = $this->shopOrder($this->player(), $variant, $shop);
        foreach (['confirm', 'markOutForDelivery', 'recordPayment', 'complete'] as $step) {
            $order = app(OrderService::class)->{$step}($order->fresh(), $shop->user);
        }

        $this->actingAs($this->finance);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $sales = Livewire::test(StoreSalesChart::class)->instance();
        $data = (fn () => $this->getData())->call($sales);
        $this->assertSame($order->total_minor, (int) array_sum($data['datasets'][0]['data']));

        // Charts load lazily after the page; render each one.
        $this->get('/admin')->assertOk();
        Livewire::test(RegistrationsChart::class)->assertSee('Registrations per week');
        Livewire::test(PlayersPerSportChart::class)->assertSee('Players per sport');
        Livewire::test(StoreSalesChart::class)->assertSee('Store sales per week');

        $organizer = $this->withMfa($this->staff(RoleName::TournamentOrganizer));
        $this->actingAs($organizer);
        $this->assertFalse(StoreSalesChart::canView());
        $this->get('/admin')->assertOk();
        $this->assertTrue(RegistrationsChart::canView());
    }

    // ---------------------------------------------------------------- Excel exports

    public function test_orders_and_statements_export_to_excel_for_the_people_who_see_them(): void
    {
        $shop = $this->shop();
        $other = $this->shop('Other Shop');
        $variant = $this->listing($shop, stock: 5);
        $order = $this->shopOrder($this->player(), $variant, $shop);
        foreach (['confirm', 'markOutForDelivery', 'recordPayment', 'complete'] as $step) {
            $order = app(OrderService::class)->{$step}($order->fresh(), $shop->user);
        }
        $this->shopOrder($this->player(), $this->listing($other, stock: 5), $other);

        // The shop owner: their own orders only (with the customer's phone they already see).
        $this->enterHub($shop);
        $rows = $this->sheet(Livewire::test(ListShopOrders::class)->callAction('xlsx'));
        $this->assertSame('Order', $rows[0][0]);
        $this->assertCount(2, $rows);
        $this->assertSame($order->number, $rows[1][0]);
        $this->assertContains('+964 751 000 1111', $rows[1]);

        $rows = $this->sheet(Livewire::test(ListStatement::class)->callAction('xlsx'));
        $this->assertSame(['Date', 'Type', 'Details'], array_slice($rows[0], 0, 3));
        $this->assertGreaterThanOrEqual(2, count($rows));

        // Staff of the shop see the orders page but never the statement.
        $helper = $this->player();
        app(SellerStaffService::class)->add($shop, $shop->user, $helper->username);
        $this->actingAs($this->withMfa($helper));
        $this->assertCount(2, $this->sheet(Livewire::test(ListShopOrders::class)->callAction('xlsx')));
        $this->expectException(HttpException::class);
        Exports::statement($shop, $helper);
    }

    public function test_store_staff_export_every_order(): void
    {
        $shop = $this->shop();
        $this->shopOrder($this->player(), $this->listing($shop), $shop);
        $this->shopOrder($this->player(), $this->listing($this->shop('Second')), Seller::where('name', 'Second')->first());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->manager);
        $rows = $this->sheet(Livewire::test(ListOrders::class)->callAction('xlsx'));
        $this->assertCount(3, $rows);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export.orders']);
    }

    /** Run an export action and read the downloaded .xlsx back as rows. */
    private function sheet($livewire): array
    {
        $download = $livewire->effects['download'] ?? null;
        $this->assertNotNull($download, 'The action should download a file.');
        $this->assertStringEndsWith('.xlsx', $download['name']);
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, base64_decode($download['content']));
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        unlink($path);

        return $rows;
    }
}
