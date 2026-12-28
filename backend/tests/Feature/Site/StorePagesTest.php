<?php

namespace Tests\Feature\Site;

use App\Enums\OrderChannel;
use App\Enums\RoleName;
use App\Models\CartItem;
use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\ListingService;
use App\Services\SellerService;
use App\Services\StoreService;
use App\Support\FeatureFlags;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Website store (Phase 5): store, product and shop pages, bag, checkout per shop, orders. */
class StorePagesTest extends TestCase
{
    private User $manager;

    private PickupLocation $pickup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->flags(true, true);
        $this->manager = $this->staff(RoleName::StoreManager);
        $this->pickup = PickupLocation::create(['name' => 'Venue desk', 'address' => 'Main street 1']);
    }

    private function flags(bool $store, bool $marketplace): void
    {
        FeatureFlag::where('key', FeatureFlags::STORE)->update(['enabled' => $store]);
        FeatureFlag::where('key', FeatureFlags::MARKETPLACE)->update(['enabled' => $marketplace]);
        FeatureFlags::flush();
    }

    private function shop(): Seller
    {
        $owner = $this->player();
        $application = app(SellerService::class)->apply($owner, [
            'business_name' => 'Padel Point', 'contact_phone' => '+964 750 000 0000', 'city' => 'Duhok',
            'categories' => ['equipment'], 'description' => 'Padel grips, balls and bags for local players.',
        ]);
        $seller = app(SellerService::class)->approve($application, $this->manager, [
            'name' => 'Padel Point', 'commission_bps' => 1000, 'agreement_reference' => 'AGR-1', 'subscription_fee_minor' => 45000,
            'subscription_starts_on' => '2026-12-01', 'verification_note' => 'Saw the business registration.', 'identity_checked' => true,
        ]);

        return app(SellerService::class)->updateHandover($seller, $owner, [
            'whatsapp_phone' => '+964 750 123 4567', 'offers_pickup' => true, 'pickup_address' => 'Shop street 5, Duhok',
            'offers_delivery' => true, 'delivery_area' => 'Duhok city', 'delivery_fee_minor' => 3000,
        ]);
    }

    private function product(?Seller $seller, string $name, int $price = 10000): ProductVariant
    {
        $product = Product::create([
            'seller_id' => $seller?->id, 'slug' => str($name)->slug().'-'.uniqid(), 'name_translations' => ['en' => $name],
            'category' => 'equipment', 'price_minor' => $price, 'currency' => StoreService::currency(), 'status' => $seller ? 'draft' : 'active',
        ]);
        ProductImage::create(['product_id' => $product->id, 'path' => 'products/test.jpg']);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'S-'.uniqid(), 'option_label' => 'One size']);
        if ($seller) {
            app(ListingService::class)->submit($product, $seller->user);
            app(ListingService::class)->approve($product, $this->manager);
            app(InventoryService::class)->setCountByShop($variant, $seller->user, 5);
        } else {
            app(InventoryService::class)->restock($variant, $this->manager, 5);
        }

        return $variant->fresh('product');
    }

    public function test_store_pages_follow_the_flags_and_show_only_public_shop_details(): void
    {
        $shop = $this->shop();
        $grip = $this->product($shop, 'Overgrip', 6000);
        $this->product(null, 'RIVALO cap');

        // The store lists the shops (RIVALO's own first); each shop page shows only its own products.
        $html = $this->get('/store')->assertOk()->assertSeeInOrder(['RIVALO', 'Padel Point'])
            ->assertSee(route('store.official'))->assertSee(route('store.shop', $shop->slug))->assertDontSee('Overgrip')->getContent();
        $this->get('/store?shop='.$shop->slug)->assertRedirect(route('store.shop', $shop->slug));
        $shopPage = $this->get('/store/s/'.$shop->slug)->assertOk()->assertSee('Overgrip')->assertDontSee('RIVALO cap')
            ->assertSee('Shop street 5, Duhok')->assertSee('Duhok city')->assertSee('3,000 IQD')->getContent();
        $this->get('/store/rivalo')->assertOk()->assertSee('RIVALO cap')->assertDontSee('Overgrip');
        $this->get('/store?q=Overgrip')->assertOk()->assertSee('Overgrip')->assertDontSee('RIVALO cap');
        $this->get('/store/p/'.$grip->product->slug)->assertOk()
            ->assertSee('Sold by')->assertSee('Sign in to buy')->assertSee('return=', false);
        foreach ([$html, $shopPage] as $page) {
            foreach (['45,000', '9647501234567', '+964 750 123 4567', 'AGR-1', '10 %'] as $private) {
                $this->assertStringNotContainsString($private, $page);
            }
        }

        $this->flags(true, false);
        $this->get('/store/s/'.$shop->slug)->assertNotFound();
        $this->get('/store/p/'.$grip->product->slug)->assertNotFound();
        $this->get('/store')->assertOk()->assertSee('RIVALO cap')->assertDontSee('Overgrip');
        $this->flags(false, false);
        $this->get('/store')->assertNotFound();
        $this->actingAs($this->player(), 'player')->get('/me/bag')->assertNotFound();
    }

    public function test_a_shop_order_on_whatsapp_is_placed_first_then_sent_to_the_shop(): void
    {
        $shop = $this->shop();
        $grip = $this->product($shop, 'Overgrip', 6000);
        $cap = $this->product(null, 'RIVALO cap', 10000);
        $buyer = $this->player(['phone' => '+964 751 000 1111']);
        $this->actingAs($buyer, 'player');

        $this->post('/store/bag', ['variant' => $grip->id, 'quantity' => 2])->assertRedirect('/me/bag');
        $this->post('/store/bag', ['variant' => $cap->id, 'quantity' => 1])->assertRedirect('/me/bag');
        $this->get('/me/bag')->assertOk()->assertSee('Check out Padel Point')->assertSee('Check out RIVALO')->assertSee('12,000 IQD');

        $this->get('/me/checkout?shop='.$shop->slug)->assertOk()
            ->assertSee('I agree that Padel Point receives my name')->assertSee('Order on WhatsApp')
            ->assertSee('+964 751 000 1111', false)->assertDontSee('RIVALO cap');

        $form = ['shop' => $shop->slug, 'fulfillment' => 'delivery', 'recipient_name' => 'Customer Person', 'recipient_phone' => '+964 751 000 1111',
            'delivery_address' => 'Malta, street 12, house 4', 'send' => 'whatsapp', 'expected_total_minor' => 15000];
        $this->from('/me/checkout?shop='.$shop->slug)->post('/me/checkout', $form)
            ->assertRedirect('/me/checkout?shop='.$shop->slug)->assertSessionHasErrors('checkout');
        $this->assertSame(0, Order::count());

        $res = $this->post('/me/checkout', $form + ['share_contact' => '1']);
        $order = Order::sole();
        $res->assertRedirect('/me/orders/'.$order->number.'?send=whatsapp');
        $this->assertSame([OrderChannel::WhatsApp, $shop->id, 15000], [$order->channel, $order->seller_id, $order->total_minor]);
        $this->assertSame([$cap->id], CartItem::where('user_id', $buyer->id)->pluck('product_variant_id')->all());

        $page = $this->get('/me/orders/'.$order->number.'?send=whatsapp')->assertOk()
            ->assertSee('One more step')->assertSee('data-whatsapp-auto="https://wa.me/9647501234567?text=', false)->getContent();
        $this->assertStringContainsString(rawurlencode($order->number), $page);
        $this->get('/me/orders')->assertOk()->assertSee($order->number)->assertSee('Padel Point');

        // Someone else's order is not found.
        $this->actingAs($this->player(), 'player')->get('/me/orders/'.$order->number)->assertNotFound();
    }

    public function test_rivalo_items_check_out_with_pickup_and_the_customer_can_cancel(): void
    {
        $cap = $this->product(null, 'RIVALO cap', 10000);
        $buyer = $this->player();
        $this->actingAs($buyer, 'player');
        $this->post('/store/bag', ['variant' => $cap->id, 'quantity' => 1]);

        $this->get('/me/checkout')->assertOk()->assertSee('Venue desk')->assertDontSee('I agree that');
        $this->post('/me/checkout', ['shop' => '', 'fulfillment' => 'pickup', 'pickup_location_id' => $this->pickup->id, 'send' => 'website'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $order = Order::sole();
        $this->assertSame([null, OrderChannel::Website], [$order->seller_id, $order->channel]);
        $this->get('/me/orders/'.$order->number)->assertOk()->assertSee('Venue desk')->assertDontSee('WhatsApp');

        $this->post('/me/orders/'.$order->number.'/cancel', ['reason' => 'Ordered by mistake'])->assertRedirect('/me/orders/'.$order->number);
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame(5, $cap->fresh()->stock);

        // Bag: quantity changes and removal; the header shows the count.
        $this->post('/store/bag', ['variant' => $cap->id, 'quantity' => 2]);
        $this->get('/store')->assertSee('Bag, 2 items');
        $this->post('/me/bag/'.$cap->id, ['quantity' => 0])->assertRedirect('/me/bag');
        $this->get('/me/bag')->assertSee('Your bag is empty');
        $this->get('/me/checkout')->assertRedirect('/me/bag');
    }

    public function test_the_store_can_be_searched_by_name_in_any_language_or_by_shop(): void
    {
        $shop = $this->shop();
        $grip = $this->product($shop, 'Pro Overgrip', 6000);
        $jersey = $this->product(null, 'Home jersey');
        $jersey->product->forceFill(['name_translations' => ['en' => 'Home jersey', 'ar' => 'قميص الفريق', 'kmr' => 'Kirasê malê']])->save();

        $this->get('/store?q=overgrip')->assertOk()->assertSee('Pro Overgrip')->assertDontSee('Home jersey')
            ->assertSee('Results for “overgrip”', false)->assertSee('noindex', false);
        $this->get('/store?q=PRO grip')->assertOk()->assertSee('Pro Overgrip');
        $this->get('/store?q=padel point')->assertOk()->assertSee('Pro Overgrip')->assertDontSee('Home jersey');
        // Arabic letter forms and Kurmanji accents are folded.
        $this->get('/store?q='.urlencode('قميص'))->assertOk()->assertSee('Home jersey')->assertDontSee('Pro Overgrip');
        $this->get('/store?q=kirase')->assertOk()->assertSee('Home jersey');
        // The search keeps the category filter, and says so when nothing matches.
        $this->get('/store?q=jersey&category=apparel')->assertOk()->assertDontSee('Home jersey')->assertSee('No products match “jersey”', false)->assertSee('Clear search');
        $this->get('/store?q='.str_repeat('a', 61))->assertRedirect();

        $this->getJson('/api/v1/store/products?q=overgrip')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $grip->product->slug);
    }

    public function test_store_pages_need_an_account_for_the_bag_and_orders(): void
    {
        $this->get('/me/bag')->assertRedirect('/sign-in');
        $this->get('/me/orders')->assertRedirect('/sign-in');
        $this->post('/store/bag', ['variant' => 1, 'quantity' => 1])->assertRedirect('/sign-in');
    }

    public function test_the_home_page_shows_products_from_the_store_while_it_is_open(): void
    {
        $shop = $this->shop();
        $grip = $this->product($shop, 'Overgrip', 6000);
        $cap = $this->product(null, 'RIVALO cap');
        $draft = Product::create([
            'slug' => 'draft-ball', 'name_translations' => ['en' => 'Draft ball'], 'category' => 'equipment',
            'price_minor' => 2000, 'currency' => StoreService::currency(), 'status' => 'draft',
        ]);

        $html = $this->get('/')->assertOk()
            ->assertSee('From the store')
            ->assertSee(route('store.product', $grip->product->slug), false)
            ->assertSee(route('store.product', $cap->product->slug), false)
            ->assertSee('6,000 IQD')
            ->assertDontSee('Draft ball')
            ->getContent();
        foreach (['45,000', '9647501234567', 'AGR-1'] as $private) {
            $this->assertStringNotContainsString($private, $html);
        }

        // A shop that stops taking orders leaves the home page with its products.
        app(SellerService::class)->suspend($shop, $this->manager, 'Paused for a stock check.');
        $this->get('/')->assertDontSee(route('store.product', $grip->product->slug), false)->assertSee('RIVALO cap');

        $this->flags(false, false);
        $this->get('/')->assertOk()->assertDontSee('From the store')->assertDontSee('RIVALO cap');
    }

    public function test_a_shop_shows_its_cover_photo_on_its_card_and_page(): void
    {
        $shop = $this->shop();
        $this->product($shop, 'Overgrip');
        $shop->forceFill(['cover_path' => 'sellers/cover-test.jpg'])->save();
        $cover = Storage::disk('public')->url('sellers/cover-test.jpg');

        $this->get('/store')->assertOk()->assertSee($cover, false);
        $this->get('/store/s/'.$shop->slug)->assertOk()->assertSee($cover, false);
    }
}
