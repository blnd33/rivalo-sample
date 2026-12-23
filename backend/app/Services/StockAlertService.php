<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainRuleException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\StockAlert;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Stock messages, sent when a size's stock crosses a line (never on every change):
 * - to the shop (owner and staff): a size fell to LOW or fewer, or sold out;
 * - to customers who asked "Tell me when it's back": a sold-out size is in stock again.
 *   Each request is answered once; the customer can ask again after that.
 * InventoryService calls changed() inside its transaction; messages go out after commit.
 */
class StockAlertService
{
    public const LOW = 3;

    /** Requests a customer can have waiting at once (spam guard). */
    public const MAX_WAITING = 30;

    public function __construct(private readonly Notifier $notifier) {}

    /** Called by InventoryService after a stock change on a locked variant. */
    public function changed(ProductVariant $variant, int $before, int $after, InventoryMovement $movement): void
    {
        $product = Product::whereKey($variant->product_id)->first(['id', 'slug', 'seller_id', 'status', 'name_translations']);
        if (! $product) {
            return;
        }

        $type = match (true) {
            $before > 0 && $after <= 0 => 'shop_stock_out',
            $before > self::LOW && $after <= self::LOW => 'shop_stock_low',
            default => null,
        };
        if ($type && $product->seller_id) {
            $seller = Seller::find($product->seller_id);
            if ($seller?->isActive()) {
                $this->notifier->send($seller->teamUserIds(), $type,
                    ['product' => $product->name(), 'size' => $variant->option_label, 'count' => $after],
                    ['seller', null], "shop_stock:{$variant->id}:{$movement->id}");
            }
        }

        if ($before <= 0 && $after > 0 && $variant->is_active && $product->status === ProductStatus::Active) {
            $waiting = StockAlert::where('product_variant_id', $variant->id)->whereNull('notified_at')->get(['id', 'user_id']);
            if ($waiting->isNotEmpty()) {
                StockAlert::whereKey($waiting->pluck('id'))->update(['notified_at' => now()]);
                $this->notifier->send($waiting->pluck('user_id')->all(), 'back_in_stock',
                    ['product' => $product->name(), 'size' => $variant->option_label],
                    ['product', $product->slug], "back_in_stock:{$variant->id}:{$movement->id}");
            }
        }
    }

    /** A customer asks to be told when a sold-out size is back. */
    public function request(ProductVariant $variant, User $user): StockAlert
    {
        if ($user->status !== UserStatus::Active) {
            throw DomainRuleException::make('forbidden', 'This account cannot do that.', 403);
        }

        return DB::transaction(function () use ($variant, $user) {
            $locked = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $product = Product::whereKey($locked->product_id)->firstOrFail();
            if ($product->status !== ProductStatus::Active || ! $locked->is_active) {
                throw DomainRuleException::make('not_on_sale', 'This product is not on sale.', 404);
            }
            if ($locked->stock > 0) {
                throw DomainRuleException::make('in_stock', 'This size is in stock. You can order it now.', 409);
            }
            $waiting = StockAlert::where('user_id', $user->id)->whereNull('notified_at')->count();
            $existing = StockAlert::where('product_variant_id', $locked->id)->where('user_id', $user->id)->first();
            if (! ($existing && $existing->notified_at === null) && $waiting >= self::MAX_WAITING) {
                throw DomainRuleException::make('too_many_alerts', 'You are waiting for :count items already. Remove some first.', 429, ['count' => self::MAX_WAITING]);
            }

            $alert = StockAlert::updateOrCreate(
                ['product_variant_id' => $locked->id, 'user_id' => $user->id],
                ['notified_at' => null],
            );
            Audit::record('store.stock_alert_requested', $alert, actorId: $user->id);

            return $alert;
        });
    }

    public function cancel(ProductVariant $variant, User $user): void
    {
        StockAlert::where('product_variant_id', $variant->id)->where('user_id', $user->id)->whereNull('notified_at')->delete();
    }

    /** @return list<int> Sizes of this product the user is waiting for. */
    public function waitingFor(Product $product, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        return StockAlert::where('user_id', $user->id)->whereNull('notified_at')
            ->whereIn('product_variant_id', ProductVariant::where('product_id', $product->id)->select('id'))
            ->pluck('product_variant_id')->map(fn ($id) => (int) $id)->all();
    }
}
