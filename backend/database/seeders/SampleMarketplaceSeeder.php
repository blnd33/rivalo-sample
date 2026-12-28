<?php

namespace Database\Seeders;

use App\Enums\Fulfillment;
use App\Enums\PayoutMethod;
use App\Enums\RoleName;
use App\Enums\SellerApplicationStatus;
use App\Enums\SellerFulfilment;
use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerApplication;
use App\Models\SellerLedgerEntry;
use App\Models\Sport;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\SellerLedgerService;
use App\Services\SellerService;
use App\Services\StoreService;
use App\Support\DemoData;
use App\Support\FeatureFlags;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DEVELOPMENT SAMPLE (Milestone 9, D22): two fictional demo sellers approved through the real
 * service, their products (one on sale, one waiting for review each) and one pending application.
 * - Corner Pocket leaves its stock with RIVALO: one completed order puts a sale on its statement,
 *   and a payout is recorded.
 * - Padel Point delivers its own orders (pickup, delivery, WhatsApp): one completed order puts
 *   RIVALO's commission on its statement, with this month's subscription.
 * The commission, fees and subscription are placeholders for development, not business decisions.
 * Switches marketplace_enabled ON for this development database only. Refuses to run in production.
 * Safe to run again: every step skips what already exists.
 */
class SampleMarketplaceSeeder extends Seeder
{
    private const SHOPS = [
        ['sample_seller_cues', 'Corner Pocket Cues', 'cue-sports', 'Billiard cues, cases and chalk.', [
            ['corner-pocket-maple-cue', 'Maple cue 57"', 'عصا بلياردو من خشب القيقب', 'Çovê bilyardoyê ji darê mêşeyê', 'equipment', 60000, 'active', [['19 oz', 3], ['20 oz', 2]]],
            ['corner-pocket-cue-case', 'Cue case', 'حقيبة عصا', 'Çenteyê çovê', 'accessories', 30000, 'pending_review', [['One size', 0]]],
        ]],
        ['sample_seller_padel', 'Padel Point Supplies', 'padel', 'Padel grips, wristbands and bags.', [
            ['padel-point-overgrip', 'Overgrip (3)', 'لفافة مقبض (3)', 'Pêçana destikê (3)', 'equipment', 6000, 'active', [['Pack of 3', 15]]],
            ['padel-point-wristband', 'Wristbands (2)', 'أساور معصم (2)', 'Bazinên zendê (2)', 'apparel', 5000, 'pending_review', [['One size', 0]]],
        ]],
    ];

    public function run(SellerService $sellers, InventoryService $inventory, StoreService $store, OrderService $orders, SellerLedgerService $ledger): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('SampleMarketplaceSeeder must never run in production.');
        }
        $admin = User::where('email', DemoData::email('sample_admin'))->first();
        $buyer = User::where('email', DemoData::email('sample_player01'))->first();
        $applicant = User::where('email', DemoData::email('sample_player02'))->first();
        if (! $admin || ! $buyer) {
            return;
        }

        FeatureFlag::where('key', FeatureFlags::MARKETPLACE)->update(['enabled' => true]);
        FeatureFlags::flush();
        $password = env('SAMPLE_DATA_PASSWORD') ?: Str::password(16, symbols: false);

        DB::transaction(function () use ($sellers, $inventory, $admin, $password) {
            foreach (self::SHOPS as [$username, $shopName, $sportSlug, $bio, $catalog]) {
                $seller = $this->shop($sellers, $admin, $password, $username, $shopName, $bio);
                $this->products($inventory, $admin, $seller, $sportSlug, $catalog);
            }
        });

        // The second shop delivers its own orders, from a fictional address and number.
        $second = Seller::whereHas('user', fn ($q) => $q->where('username', self::SHOPS[1][0]))->first();
        if ($second && ! SellerLedgerEntry::where('seller_id', $second->id)->exists()) {
            $this->shopDelivers($sellers, $inventory, $store, $orders, $ledger, $admin, $buyer, $second);
        }

        // One completed pickup order through the real services, so the first shop's statement has a
        // sale, and a recorded payout of half of it.
        $first = Seller::whereHas('user', fn ($q) => $q->where('username', self::SHOPS[0][0]))->first();
        $pickup = PickupLocation::where('is_active', true)->first();
        if ($first && $pickup && FeatureFlags::enabled(FeatureFlags::STORE) && ! SellerLedgerEntry::where('seller_id', $first->id)->exists()) {
            DB::transaction(function () use ($first, $pickup, $buyer, $admin, $store, $orders, $ledger) {
                $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('seller_id', $first->id)->where('status', 'active'))
                    ->where('stock', '>', 0)->orderBy('id')->firstOrFail();
                $store->setQuantity($buyer, $variant, 1);
                $order = $store->checkout($buyer, ['fulfillment' => Fulfillment::Pickup->value, 'pickup_location_id' => $pickup->id]);
                $orders->confirm($order, $admin);
                $orders->markReady($order, $admin);
                $orders->recordPayment($order, $admin);
                $orders->complete($order, $admin);
                Order::whereKey($order->id)->update(['is_sample_data' => true]);
                $ledger->recordPayout($first, $admin, intdiv($ledger->summary($first)['owed'], 2), PayoutMethod::Cash, 'Receipt', now());
            });
        }

        if ($applicant && ! Seller::where('user_id', $applicant->id)->exists()
            && ! SellerApplication::where('user_id', $applicant->id)->where('status', SellerApplicationStatus::Pending->value)->exists()) {
            $application = $sellers->apply($applicant, [
                'business_name' => 'Five-a-side Kit Co.',
                'contact_phone' => '+000 000 0001',
                'city' => 'Erbil',
                'categories' => ['jerseys', 'apparel'],
                'description' => 'Custom team kits and training wear, printed in Erbil.',
            ]);
            $application->forceFill(['is_sample_data' => true])->save();
        }

        $this->command?->info('Sample marketplace created and marketplace_enabled switched on (development database only).');
    }

    private function shopDelivers(SellerService $sellers, InventoryService $inventory, StoreService $store, OrderService $orders, SellerLedgerService $ledger, User $admin, User $buyer, Seller $seller): void
    {
        DB::transaction(function () use ($sellers, $inventory, $store, $orders, $ledger, $admin, $buyer, $seller) {
            // RIVALO hands back what it held, then the shop takes over its own orders.
            ProductVariant::whereIn('product_id', Product::select('id')->where('seller_id', $seller->id))->where('stock', '>', 0)->get()
                ->each(fn (ProductVariant $v) => $inventory->returnToSeller($v, $admin, $v->stock, 'The shop keeps its own stock'));
            $seller = $sellers->changeFulfilment($seller, $admin, SellerFulfilment::Shop, 'Agreement signed at the RIVALO office');
            $sellers->changeSubscription($seller, $admin, 25000, now()->toDateString(), 'Agreement signed at the RIVALO office');
            $seller = $sellers->updateHandover($seller, $admin, [
                'whatsapp_phone' => '+000 0000 0000',
                'offers_pickup' => true, 'pickup_address' => '60m Street, Erbil', 'pickup_hours' => 'Daily 10:00–21:00',
                'offers_delivery' => true, 'delivery_area' => 'Erbil', 'delivery_fee_minor' => 3000, 'delivery_estimate' => 'Same day',
            ]);
            ProductVariant::whereIn('product_id', Product::select('id')->where('seller_id', $seller->id)->where('status', 'active'))->get()
                ->each(fn (ProductVariant $v) => $inventory->setCountByShop($v, $seller->user, 12));
            $ledger->chargeSubscriptions(now());

            if (FeatureFlags::enabled(FeatureFlags::STORE)) {
                $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('seller_id', $seller->id)->where('status', 'active'))
                    ->where('stock', '>', 0)->orderBy('id')->firstOrFail();
                $store->setQuantity($buyer, $variant, 2);
                $order = $store->checkout($buyer, ['shop' => $seller->slug, 'channel' => 'website', 'fulfillment' => Fulfillment::Pickup->value,
                    'recipient_name' => 'Aram Karim', 'recipient_phone' => '+000 000 0002', 'share_contact' => true]);
                $orders->confirm($order, $seller->user);
                $orders->markReady($order, $seller->user);
                $orders->complete($order, $seller->user);
                Order::whereKey($order->id)->update(['is_sample_data' => true]);
            }
        });
    }

    private function shop(SellerService $sellers, User $admin, string $password, string $username, string $shopName, string $bio): Seller
    {
        $user = User::where('email', DemoData::email($username))->first();
        if (! $user) {
            $user = User::create([
                'username' => DemoData::username($username),
                'email' => DemoData::email($username),
                'password' => $password,
                'display_name' => $shopName,
                'city' => 'Erbil',
            ]);
            $user->forceFill(['email_verified_at' => now(), 'is_sample_data' => true])->save();
            $user->assignRole(RoleName::Player->value);
        }
        if ($seller = Seller::where('user_id', $user->id)->first()) {
            return $seller;
        }

        $application = SellerApplication::where('user_id', $user->id)->where('status', SellerApplicationStatus::Pending->value)->first()
            ?? $sellers->apply($user, [
                'business_name' => $shopName,
                'contact_phone' => '+000 000 0000',
                'city' => 'Erbil',
                'categories' => ['equipment', 'accessories'],
                'description' => ''.$bio,
            ]);
        $application->forceFill(['is_sample_data' => true])->save();
        $seller = $sellers->approve($application, $admin, [
            'name' => $shopName,
            'commission_bps' => 1500,
            'agreement_reference' => 'Agreement signed at the RIVALO office',
            'verification_note' => 'Shop visited and ID checked by RIVALO staff.',
            'identity_checked' => true,
            'fulfilment' => SellerFulfilment::Rivalo->value,
        ]);
        $seller->forceFill(['is_sample_data' => true, 'bio_translations' => ['en' => ''.$bio]])->save();

        return $seller;
    }

    private function products(InventoryService $inventory, User $admin, Seller $seller, string $sportSlug, array $catalog): void
    {
        $sportId = Sport::where('slug', $sportSlug)->value('id');
        foreach ($catalog as $i => [$slug, $en, $ar, $kmr, $category, $price, $status, $sizes]) {
            if (Product::where('slug', $slug)->exists()) {
                continue;
            }
            $product = Product::create([
                'seller_id' => $seller->id,
                'slug' => $slug,
                'name_translations' => ['en' => $en, 'ar' => $ar, 'kmr' => $kmr],
                'description_translations' => ['en' => 'Sold and delivered by a RIVALO partner shop.'],
                'category' => $category,
                'sport_id' => $sportId,
                'price_minor' => $price,
                'currency' => StoreService::currency(),
                'status' => $status,
                'sort_order' => 10 + $i,
                'submitted_at' => now(),
                'reviewed_at' => $status === 'active' ? now() : null,
                'reviewed_by_id' => $status === 'active' ? $admin->id : null,
            ]);
            $product->forceFill(['is_sample_data' => true])->save();
            foreach ($sizes as $j => [$label, $stock]) {
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => strtoupper(substr(md5($slug), 0, 6)).'-'.strtoupper(str_replace(' ', '', $label)),
                    'option_label' => $label,
                    'sort_order' => $j,
                ]);
                if ($stock > 0) {
                    $inventory->restock($variant, $admin, $stock, 'Stock brought in by the seller');
                }
            }
        }
    }
}
