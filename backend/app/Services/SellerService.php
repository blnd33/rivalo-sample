<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductCategory;
use App\Enums\ProductStatus;
use App\Enums\RoleName;
use App\Enums\SellerApplicationStatus;
use App\Enums\SellerFulfilment;
use App\Enums\SellerStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerApplication;
use App\Models\User;
use App\Support\Audit;
use App\Support\FeatureFlags;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Approved outside sellers (Milestone 9): applications from players, staff approval with the
 * terms of the signed agreement, and suspending or closing a shop.
 *
 * Nothing is assumed about a seller: the commission comes from the agreement staff enter at
 * approval (there is no default rate), and staff must confirm what they checked about the seller.
 * Staff never review their own application or change their own shop.
 */
class SellerService
{
    public function __construct(private readonly Notifier $notifier) {}

    public static function marketplaceOpen(): bool
    {
        return FeatureFlags::enabled(FeatureFlags::STORE) && FeatureFlags::enabled(FeatureFlags::MARKETPLACE);
    }

    public function assertMarketplaceOpen(): void
    {
        if (! self::marketplaceOpen()) {
            throw DomainRuleException::make('marketplace_closed', 'Selling on RIVALO is not open yet.', 404);
        }
    }

    // ---------------------------------------------------------------- Applications (players)

    /**
     * @param  array{business_name: string, contact_phone: string, city: string, categories: list<string>, description: string, link?: ?string}  $data
     */
    public function apply(User $user, array $data): SellerApplication
    {
        $this->assertMarketplaceOpen();
        if (! $user->isActive()) {
            throw DomainRuleException::make('account_unavailable', 'Your account cannot apply to sell.', 403);
        }
        if (! $user->hasVerifiedEmail()) {
            throw DomainRuleException::make('email_unverified', 'Verify your email address before applying.', 403);
        }
        $categories = array_values(array_unique(array_filter($data['categories'] ?? [], fn ($c) => ProductCategory::tryFrom((string) $c) !== null)));
        if ($categories === []) {
            throw DomainRuleException::make('categories_required', 'Choose what you would sell.');
        }

        return DB::transaction(function () use ($user, $data, $categories) {
            User::whereKey($user->id)->lockForUpdate()->first();
            if (Seller::where('user_id', $user->id)->exists()) {
                throw DomainRuleException::make('already_seller', 'You already have a shop on RIVALO.', 409);
            }
            if (SellerApplication::where('user_id', $user->id)->where('status', SellerApplicationStatus::Pending->value)->exists()) {
                throw DomainRuleException::make('application_pending', 'Your application is already being reviewed.', 409);
            }

            $application = SellerApplication::create([
                'user_id' => $user->id,
                'business_name' => trim($data['business_name']),
                'contact_phone' => trim($data['contact_phone']),
                'city' => trim($data['city']),
                'categories' => implode(',', $categories),
                'description' => trim($data['description']),
                'link' => filled($data['link'] ?? null) ? trim($data['link']) : null,
                'status' => SellerApplicationStatus::Pending,
            ]);
            Audit::record('seller.application_submitted', $application, actorId: $user->id);

            return $application;
        });
    }

    public function withdraw(SellerApplication $application, User $user): SellerApplication
    {
        if ($application->user_id !== $user->id) {
            throw DomainRuleException::make('not_found', 'Not found.', 404);
        }

        return DB::transaction(function () use ($application, $user) {
            $application = SellerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== SellerApplicationStatus::Pending) {
                throw DomainRuleException::make('application_closed', 'This application was already decided.', 409);
            }
            $application->update(['status' => SellerApplicationStatus::Withdrawn]);
            Audit::record('seller.application_withdrawn', $application, actorId: $user->id);

            return $application;
        });
    }

    // ---------------------------------------------------------------- Decisions (staff)

    private function assertStaff(User $staff, ?int $subjectUserId = null): void
    {
        if (! $staff->can('sellers.manage')) {
            throw DomainRuleException::make('forbidden', 'Only staff who manage sellers can do this.', 403);
        }
        if ($subjectUserId !== null && $subjectUserId === $staff->id) {
            throw DomainRuleException::make('conflict_of_interest', 'You cannot review or change your own shop. Ask another staff member.', 403);
        }
    }

    /**
     * @param  array{name: string, slug?: ?string, commission_bps: int, agreement_reference: string, verification_note: string, identity_checked: bool}  $data
     */
    public function approve(SellerApplication $application, User $staff, array $data): Seller
    {
        $this->assertStaff($staff, $application->user_id);
        if (($data['identity_checked'] ?? false) !== true) {
            throw DomainRuleException::make('verification_required', 'Confirm that you checked who the seller is before approving.');
        }
        $bps = (int) $data['commission_bps'];
        if ($bps < 0 || $bps > 10000) {
            throw DomainRuleException::make('invalid_commission', 'The commission must be between 0 % and 100 %.');
        }
        if (mb_strlen(trim((string) $data['agreement_reference'])) < 3) {
            throw DomainRuleException::make('agreement_required', 'Enter the reference of the signed seller agreement.');
        }
        if (mb_strlen(trim((string) $data['verification_note'])) < 10) {
            throw DomainRuleException::make('verification_required', 'Describe what you checked (for example the ID or business registration you saw).');
        }
        // D22: shops deliver their own orders unless their agreement says RIVALO keeps and sells the stock.
        $fulfilment = SellerFulfilment::tryFrom((string) ($data['fulfilment'] ?? SellerFulfilment::Shop->value))
            ?? throw DomainRuleException::make('invalid_fulfilment', 'Choose who hands the orders over.');
        [$fee, $startsOn] = $this->subscriptionTerms($data['subscription_fee_minor'] ?? null, $data['subscription_starts_on'] ?? null);

        $seller = DB::transaction(function () use ($application, $staff, $data, $bps, $fulfilment, $fee, $startsOn) {
            $application = SellerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== SellerApplicationStatus::Pending) {
                throw DomainRuleException::make('application_closed', 'This application was already decided.', 409);
            }
            $owner = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            if (! $owner->isActive()) {
                throw DomainRuleException::make('account_unavailable', 'The applicant\'s account is not active.', 409);
            }
            if (Seller::where('user_id', $owner->id)->exists()) {
                throw DomainRuleException::make('already_seller', 'This person already has a shop.', 409);
            }

            $name = trim($data['name']);
            $slug = $this->uniqueSlug(filled($data['slug'] ?? null) ? $data['slug'] : $name);
            $seller = Seller::create([
                'user_id' => $owner->id,
                'slug' => $slug,
                'name' => $name,
                'contact_phone' => $application->contact_phone,
                'contact_email' => $owner->email,
                'status' => SellerStatus::Active,
                'commission_bps' => $bps,
                'fulfilment' => $fulfilment,
                'subscription_fee_minor' => $fee,
                'subscription_starts_on' => $startsOn,
                'agreement_reference' => trim($data['agreement_reference']),
                'verification_note' => trim($data['verification_note']),
                'approved_by_id' => $staff->id,
                'approved_at' => now(),
            ]);
            $application->update([
                'status' => SellerApplicationStatus::Approved,
                'reviewed_by_id' => $staff->id,
                'reviewed_at' => now(),
                'seller_id' => $seller->id,
            ]);
            $owner->assignRole(RoleName::Seller->value);
            Audit::record('seller.approved', $seller, new: ['commission_bps' => $bps, 'agreement_reference' => $seller->agreement_reference], actorId: $staff->id);

            return $seller;
        });
        $this->notifier->send([$seller->user_id], 'seller_application_approved', ['shop' => $seller->name], ['seller', null], "seller_approved:{$seller->id}");

        return $seller;
    }

    public function reject(SellerApplication $application, User $staff, string $reason): SellerApplication
    {
        $this->assertStaff($staff, $application->user_id);
        if (mb_strlen(trim($reason)) < 3) {
            throw DomainRuleException::make('reason_required', 'A reason is required.');
        }

        $application = DB::transaction(function () use ($application, $staff, $reason) {
            $application = SellerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== SellerApplicationStatus::Pending) {
                throw DomainRuleException::make('application_closed', 'This application was already decided.', 409);
            }
            $application->update([
                'status' => SellerApplicationStatus::Rejected,
                'decision_note' => mb_substr(trim($reason), 0, 500),
                'reviewed_by_id' => $staff->id,
                'reviewed_at' => now(),
            ]);
            Audit::record('seller.application_rejected', $application, reason: $reason, actorId: $staff->id);

            return $application;
        });
        $this->notifier->send([$application->user_id], 'seller_application_rejected', ['reason' => $application->decision_note], ['seller', null], "seller_rejected:{$application->id}");

        return $application;
    }

    // ---------------------------------------------------------------- Shop status (staff)

    /** The shop's listings leave the store at once. Statements stay readable in the Seller Hub. */
    public function suspend(Seller $seller, User $staff, string $reason): Seller
    {
        return $this->changeStatus($seller, $staff, [SellerStatus::Active], SellerStatus::Suspended, $reason, 'seller_suspended');
    }

    public function reinstate(Seller $seller, User $staff): Seller
    {
        return $this->changeStatus($seller, $staff, [SellerStatus::Suspended], SellerStatus::Active, null, 'seller_reinstated');
    }

    /** Closing archives every listing. Unsold stock is handed back with "Returned to seller". */
    public function close(Seller $seller, ?User $staff, string $reason): Seller
    {
        return $this->changeStatus($seller, $staff, [SellerStatus::Active, SellerStatus::Suspended], SellerStatus::Closed, $reason, 'seller_closed');
    }

    private function changeStatus(Seller $seller, ?User $staff, array $from, SellerStatus $to, ?string $reason, string $message): Seller
    {
        if ($staff) {
            $this->assertStaff($staff, $seller->user_id);
        }
        if ($to !== SellerStatus::Active && mb_strlen(trim((string) $reason)) < 3) {
            throw DomainRuleException::make('reason_required', 'A reason is required.');
        }

        $seller = DB::transaction(function () use ($seller, $staff, $from, $to, $reason) {
            $seller = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            if (! in_array($seller->status, $from, true)) {
                throw DomainRuleException::make('invalid_seller_transition', 'This shop is :status.', 409, ['status' => $seller->status->label()]);
            }
            $old = $seller->status;
            $seller->update(['status' => $to, 'status_reason' => $reason !== null ? mb_substr(trim($reason), 0, 500) : null]);
            if ($to === SellerStatus::Closed) {
                Product::where('seller_id', $seller->id)->where('status', '!=', ProductStatus::Archived->value)->update(['status' => ProductStatus::Archived->value]);
            }
            Audit::record('seller.status_changed', $seller, ['status' => $old->value], ['status' => $to->value], $reason, $staff?->id);

            return $seller;
        });
        if ($staff) {
            $this->notifier->send([$seller->user_id], $message, ['shop' => $seller->name, 'reason' => $seller->status_reason], ['seller', null]);
        }

        return $seller;
    }

    /** New orders use the new rate; lines already ordered keep the rate agreed at the time. */
    public function changeCommission(Seller $seller, User $staff, int $bps, string $note): Seller
    {
        $this->assertStaff($staff, $seller->user_id);
        if ($bps < 0 || $bps > 10000) {
            throw DomainRuleException::make('invalid_commission', 'The commission must be between 0 % and 100 %.');
        }
        if (mb_strlen(trim($note)) < 3) {
            throw DomainRuleException::make('agreement_required', 'Enter the reference of the signed seller agreement.');
        }

        return DB::transaction(function () use ($seller, $staff, $bps, $note) {
            $seller = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $old = $seller->commission_bps;
            if ($old === $bps) {
                return $seller;
            }
            $seller->update(['commission_bps' => $bps, 'agreement_reference' => mb_substr(trim($note), 0, 120)]);
            Audit::record('seller.commission_changed', $seller, ['commission_bps' => $old], ['commission_bps' => $bps], $note, $staff->id);

            return $seller;
        });
    }

    /**
     * The monthly subscription from the shop's agreement. A fee of null or 0 means none.
     *
     * @return array{0: ?int, 1: ?string}
     */
    private function subscriptionTerms(mixed $fee, mixed $startsOn): array
    {
        if ($fee === null || $fee === '' || (int) $fee === 0) {
            return [null, null];
        }
        if (! is_numeric($fee) || (int) $fee < 0) {
            throw DomainRuleException::make('invalid_amount', 'Enter the monthly subscription from the agreement.');
        }
        if (blank($startsOn)) {
            throw DomainRuleException::make('start_date_required', 'Enter the month the subscription starts.');
        }

        return [(int) $fee, Carbon::parse($startsOn)->startOfMonth()->toDateString()];
    }

    /** Staff set or end a shop's monthly subscription, from its signed agreement. Months already charged stay. */
    public function changeSubscription(Seller $seller, User $staff, ?int $feeMinor, ?string $startsOn, string $agreementReference): Seller
    {
        $this->assertStaff($staff, $seller->user_id);
        if (mb_strlen(trim($agreementReference)) < 3) {
            throw DomainRuleException::make('agreement_required', 'Enter the reference of the signed seller agreement.');
        }
        [$fee, $start] = $this->subscriptionTerms($feeMinor, $startsOn);

        return DB::transaction(function () use ($seller, $staff, $fee, $start, $agreementReference) {
            $seller = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $old = ['subscription_fee_minor' => $seller->subscription_fee_minor, 'subscription_starts_on' => $seller->subscription_starts_on?->toDateString()];
            $seller->update(['subscription_fee_minor' => $fee, 'subscription_starts_on' => $start, 'agreement_reference' => mb_substr(trim($agreementReference), 0, 120)]);
            Audit::record('seller.subscription_changed', $seller, $old, ['subscription_fee_minor' => $fee, 'subscription_starts_on' => $start], $agreementReference, $staff->id);

            return $seller;
        });
    }

    /**
     * Staff switch who hands a shop's orders over. Only with no open orders for its products, and,
     * when the shop takes over, once RIVALO holds none of its stock (hand it back first).
     */
    public function changeFulfilment(Seller $seller, User $staff, SellerFulfilment $to, string $agreementReference): Seller
    {
        $this->assertStaff($staff, $seller->user_id);
        if (mb_strlen(trim($agreementReference)) < 3) {
            throw DomainRuleException::make('agreement_required', 'Enter the reference of the signed seller agreement.');
        }

        return DB::transaction(function () use ($seller, $staff, $to, $agreementReference) {
            $seller = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $old = $seller->fulfilment;
            if ($old === $to) {
                return $seller;
            }
            $open = Order::whereIn('status', [OrderStatus::Placed->value, OrderStatus::Confirmed->value, OrderStatus::Ready->value, OrderStatus::OutForDelivery->value])
                ->where(fn ($q) => $q->where('seller_id', $seller->id)->orWhereIn('id', OrderItem::select('order_id')->where('seller_id', $seller->id)))
                ->exists();
            if ($open) {
                throw DomainRuleException::make('open_orders', 'Finish or cancel this shop\'s open orders first.', 409);
            }
            if ($to === SellerFulfilment::Shop && ProductVariant::whereIn('product_id', Product::select('id')->where('seller_id', $seller->id))->where('stock', '>', 0)->exists()) {
                throw DomainRuleException::make('stock_at_rivalo', 'RIVALO still holds stock for this shop. Hand it back first.', 409);
            }
            $seller->update(['fulfilment' => $to, 'agreement_reference' => mb_substr(trim($agreementReference), 0, 120)]);
            Audit::record('seller.fulfilment_changed', $seller, ['fulfilment' => $old->value], ['fulfilment' => $to->value], $agreementReference, $staff->id);

            return $seller;
        });
    }

    /**
     * How a shop that delivers its own orders hands them over. Changed by the shop (Seller Hub) or
     * by marketplace staff. Customers see these details; orders already placed keep theirs.
     *
     * @param  array{whatsapp_phone?: ?string, offers_pickup?: bool, pickup_address?: ?string, pickup_hours?: ?string,
     *     offers_delivery?: bool, delivery_area?: ?string, delivery_fee_minor?: ?int, delivery_estimate?: ?string}  $data
     */
    public function updateHandover(Seller $seller, User $actor, array $data): Seller
    {
        $isOwner = $seller->user_id === $actor->id;
        if ($isOwner ? ! $seller->isActive() : ! $actor->can('sellers.manage')) {
            throw DomainRuleException::make('forbidden', 'You cannot change this shop.', 403);
        }
        $clean = fn ($v, int $max) => filled($v) ? mb_substr(trim((string) $v), 0, $max) : null;
        $whatsapp = filled($data['whatsapp_phone'] ?? null) ? preg_replace('/\D+/', '', (string) $data['whatsapp_phone']) : null;
        if ($whatsapp !== null && (strlen($whatsapp) < 8 || strlen($whatsapp) > 15)) {
            throw DomainRuleException::make('invalid_whatsapp', 'Enter the WhatsApp number with the country code, for example +964 750 123 4567.');
        }
        $values = [
            'whatsapp_phone' => $whatsapp,
            'offers_pickup' => (bool) ($data['offers_pickup'] ?? false),
            'pickup_address' => $clean($data['pickup_address'] ?? null, 255),
            'pickup_hours' => $clean($data['pickup_hours'] ?? null, 120),
            'offers_delivery' => (bool) ($data['offers_delivery'] ?? false),
            'delivery_area' => $clean($data['delivery_area'] ?? null, 160),
            'delivery_fee_minor' => isset($data['delivery_fee_minor']) && $data['delivery_fee_minor'] !== '' ? (int) $data['delivery_fee_minor'] : null,
            'delivery_estimate' => $clean($data['delivery_estimate'] ?? null, 60),
        ];
        if ($values['offers_pickup'] && $values['pickup_address'] === null) {
            throw DomainRuleException::make('pickup_address_required', 'Enter the address where customers pick up their orders.');
        }
        if ($values['offers_delivery'] && ($values['delivery_area'] === null || $values['delivery_fee_minor'] === null || $values['delivery_fee_minor'] < 0)) {
            throw DomainRuleException::make('delivery_terms_required', 'Enter the areas you deliver to and your delivery fee (0 for free delivery).');
        }

        return DB::transaction(function () use ($seller, $actor, $values) {
            $seller = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $old = $seller->only(array_keys($values));
            $seller->update($values);
            Audit::record('seller.handover_changed', $seller, $old, $values, actorId: $actor->id);

            return $seller;
        });
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::limit(Str::slug($source), 60, '') ?: 'shop';
        $slug = $base;
        for ($i = 2; Seller::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
