<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shops that deliver their own orders (decision D22, December 2026).
 *
 * A shop either delivers its own orders ("shop": it hands over the items, collects the cash and
 * owes RIVALO a commission on each completed sale) or leaves its stock with RIVALO ("rivalo":
 * the earlier consignment model, unchanged). Shops may also pay RIVALO a monthly subscription.
 * Amounts and rates come from each shop's signed agreement; nothing has a default.
 *
 * Orders now belong to whoever hands them over: seller_id NULL = RIVALO, otherwise that shop.
 * Customers agree at checkout that the shop receives their name, phone number and address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('fulfilment', 10)->default('shop')->after('status_reason'); // shop | rivalo
            // How the shop hands orders over (shops that deliver their own orders only).
            $table->string('whatsapp_phone', 20)->nullable(); // digits with country code, e.g. 9647501234567
            $table->boolean('offers_pickup')->default(false);
            $table->string('pickup_address', 255)->nullable();
            $table->string('pickup_hours', 120)->nullable();
            $table->boolean('offers_delivery')->default(false);
            $table->string('delivery_area', 160)->nullable(); // "Duhok city and Zakho"
            $table->unsignedBigInteger('delivery_fee_minor')->nullable(); // the shop's own fee, kept by the shop
            $table->string('delivery_estimate', 60)->nullable();
            // From the signed agreement (staff only). NULL = no subscription.
            $table->unsignedBigInteger('subscription_fee_minor')->nullable();
            $table->date('subscription_starts_on')->nullable();
        });
        // Shops approved before this change kept their stock at RIVALO.
        DB::table('sellers')->update(['fulfilment' => 'rivalo']);

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->after('user_id')->constrained()->restrictOnDelete(); // NULL = RIVALO hands it over
            $table->string('channel', 10)->default('app')->after('status'); // app | website | whatsapp
            $table->string('pickup_address', 255)->nullable(); // the shop's pickup address at the time of the order
            $table->timestampTz('contact_shared_at')->nullable(); // the customer agreed the shop receives their details
            $table->index(['seller_id', 'status', 'placed_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE sellers ADD CONSTRAINT sellers_fulfilment_check CHECK (fulfilment IN ('shop','rivalo'))");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_channel_check CHECK (channel IN ('app','website','whatsapp'))");
            DB::statement('ALTER TABLE seller_ledger_entries DROP CONSTRAINT seller_ledger_type_check');
            DB::statement("ALTER TABLE seller_ledger_entries ADD CONSTRAINT seller_ledger_type_check CHECK (type IN ('sale','return','adjustment','payout','commission','subscription','payment'))");
            DB::statement('ALTER TABLE seller_ledger_entries ADD CONSTRAINT seller_ledger_charges_negative CHECK (type NOT IN (\'commission\',\'subscription\') OR amount_minor <= 0)');
            DB::statement('ALTER TABLE seller_ledger_entries ADD CONSTRAINT seller_ledger_payment_positive CHECK (type <> \'payment\' OR amount_minor > 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE seller_ledger_entries DROP CONSTRAINT IF EXISTS seller_ledger_charges_negative');
            DB::statement('ALTER TABLE seller_ledger_entries DROP CONSTRAINT IF EXISTS seller_ledger_payment_positive');
            DB::statement('ALTER TABLE seller_ledger_entries DROP CONSTRAINT seller_ledger_type_check');
            DB::statement("ALTER TABLE seller_ledger_entries ADD CONSTRAINT seller_ledger_type_check CHECK (type IN ('sale','return','adjustment','payout'))");
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['seller_id', 'status', 'placed_at']);
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn(['channel', 'pickup_address', 'contact_shared_at']);
        });
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['fulfilment', 'whatsapp_phone', 'offers_pickup', 'pickup_address', 'pickup_hours', 'offers_delivery',
                'delivery_area', 'delivery_fee_minor', 'delivery_estimate', 'subscription_fee_minor', 'subscription_starts_on']);
        });
    }
};
