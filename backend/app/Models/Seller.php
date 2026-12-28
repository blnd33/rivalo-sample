<?php

namespace App\Models;

use App\Enums\SellerFulfilment;
use App\Enums\SellerStatus;
use App\Services\StoreService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * An approved outside seller (Milestone 9). Public: name, bio, logo and, for shops that deliver
 * their own orders, how they hand orders over (WhatsApp number, pickup address, delivery area and
 * fee). Private (staff and the seller only): contact details, commission, subscription,
 * agreement and verification notes, balance.
 */
#[Fillable([
    'user_id', 'slug', 'name', 'bio_translations', 'logo_path', 'cover_path', 'contact_phone', 'contact_email', 'business_address',
    'status', 'status_reason', 'commission_bps', 'agreement_reference', 'verification_note', 'approved_by_id', 'approved_at',
    'fulfilment', 'whatsapp_phone', 'offers_pickup', 'pickup_address', 'pickup_hours', 'offers_delivery', 'delivery_area',
    'delivery_fee_minor', 'delivery_estimate', 'subscription_fee_minor', 'subscription_starts_on',
])]
#[Hidden(['contact_phone', 'contact_email', 'business_address', 'commission_bps', 'agreement_reference', 'verification_note', 'status_reason',
    'subscription_fee_minor', 'subscription_starts_on'])]
class Seller extends Model
{
    protected $attributes = ['status' => 'active', 'fulfilment' => 'shop', 'offers_pickup' => false, 'offers_delivery' => false, 'is_sample_data' => false];

    protected function casts(): array
    {
        return [
            'bio_translations' => 'array',
            'status' => SellerStatus::class,
            'fulfilment' => SellerFulfilment::class,
            'offers_pickup' => 'boolean',
            'offers_delivery' => 'boolean',
            'delivery_fee_minor' => 'integer',
            'subscription_fee_minor' => 'integer',
            'subscription_starts_on' => 'date',
            'commission_bps' => 'integer',
            'approved_at' => 'datetime',
            'is_sample_data' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(SellerLedgerEntry::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(SellerStaff::class);
    }

    /**
     * Everyone who runs the shop day to day: the owner and their staff (for order and stock
     * messages). Money messages go to the owner only.
     *
     * @return list<int>
     */
    public function teamUserIds(): array
    {
        return array_values(array_unique(array_merge([(int) $this->user_id], $this->staff()->pluck('user_id')->map(fn ($id) => (int) $id)->all())));
    }

    public function isActive(): bool
    {
        return $this->status === SellerStatus::Active;
    }

    /** The shop hands its own orders over (and collects the cash). */
    public function deliversOwnOrders(): bool
    {
        return $this->fulfilment === SellerFulfilment::Shop;
    }

    public function canPickup(): bool
    {
        return $this->offers_pickup && filled($this->pickup_address);
    }

    public function canDeliver(): bool
    {
        return $this->offers_delivery && filled($this->delivery_area) && $this->delivery_fee_minor !== null;
    }

    /** Active shops with a way to hand orders over (see takesOrders()). */
    public function scopeTakingOrders(Builder $q): Builder
    {
        return $q->where('status', SellerStatus::Active->value)->where(fn (Builder $w) => $w
            ->where('fulfilment', SellerFulfilment::Rivalo->value)
            ->orWhere(fn (Builder $p) => $p->where('offers_pickup', true)->whereNotNull('pickup_address')->where('pickup_address', '<>', ''))
            ->orWhere(fn (Builder $d) => $d->where('offers_delivery', true)->whereNotNull('delivery_area')->where('delivery_area', '<>', '')->whereNotNull('delivery_fee_minor')));
    }

    /** A shop that delivers its own orders takes orders only once it has a way to hand them over. */
    public function takesOrders(): bool
    {
        return $this->isActive() && (! $this->deliversOwnOrders() || $this->canPickup() || $this->canDeliver());
    }

    /** "https://wa.me/9647501234567?text=…", or null without a WhatsApp number. */
    public function whatsappUrl(?string $text = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_phone);
        if (strlen($digits) < 8) {
            return null;
        }

        return 'https://wa.me/'.$digits.($text !== null ? '?text='.rawurlencode($text) : '');
    }

    public function bio(?string $locale = null): ?string
    {
        $t = $this->bio_translations ?? [];
        $l = $locale ?? app()->getLocale();

        return filled($t[$l] ?? null) ? $t[$l] : ($t['en'] ?? null);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /** "12.5 %" */
    public function commissionLabel(): string
    {
        return rtrim(rtrim(number_format($this->commission_bps / 100, 2, '.', ''), '0'), '.').' %';
    }

    /** What RIVALO owes the seller, in the store currency (negative = the seller owes RIVALO). */
    public function balance(?string $currency = null): int
    {
        return (int) $this->ledger()->where('currency', $currency ?? StoreService::currency())->sum('amount_minor');
    }
}
