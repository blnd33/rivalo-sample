<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Seller;
use App\Models\SellerStaff;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Shop staff (D25 update): the shop owner adds RIVALO accounts that help in the Seller Hub with
 * orders and stock. Staff never see money (sales, statement, payouts) and cannot change
 * listings, photos, the shop profile or the team. A person works for one shop at a time and
 * cannot be staff while owning a shop. Staff sign in with their own account and authenticator
 * app, so every action is recorded under their own name.
 */
class SellerStaffService
{
    public const MAX_STAFF = 10;

    public function __construct(private readonly Notifier $notifier) {}

    /** Adds a person by username or email. */
    public function add(Seller $seller, User $owner, string $login): SellerStaff
    {
        $login = mb_strtolower(trim($login));

        return DB::transaction(function () use ($seller, $owner, $login) {
            $shop = Seller::whereKey($seller->id)->lockForUpdate()->firstOrFail();
            $this->assertOwner($shop, $owner);

            $person = User::where(fn ($q) => $q->where('username', ltrim($login, '@'))->orWhere('email', $login))->first();
            if (! $person || $person->status !== UserStatus::Active) {
                throw DomainRuleException::make('staff_not_found', 'No active RIVALO account with that username or email.', 422);
            }
            if (! $person->hasVerifiedEmail()) {
                throw DomainRuleException::make('staff_unverified', 'That account has not verified its email yet.', 422);
            }
            if ($person->id === $shop->user_id) {
                throw DomainRuleException::make('staff_is_owner', 'You own this shop already.', 422);
            }
            if (Seller::where('user_id', $person->id)->exists()) {
                throw DomainRuleException::make('staff_owns_shop', 'That account owns a shop and cannot be staff at another.', 422);
            }
            if (SellerStaff::where('user_id', $person->id)->exists()) {
                throw DomainRuleException::make('staff_taken', 'That account already helps a shop. They must be removed there first.', 422);
            }
            if (SellerStaff::where('seller_id', $shop->id)->count() >= self::MAX_STAFF) {
                throw DomainRuleException::make('staff_limit', 'A shop can have up to :count staff.', 422, ['count' => self::MAX_STAFF]);
            }

            $staff = SellerStaff::create(['seller_id' => $shop->id, 'user_id' => $person->id, 'added_by_id' => $owner->id]);
            Audit::record('seller.staff_added', $shop, new: ['user_id' => $person->id], actorId: $owner->id);
            $this->notifier->send([$person->id], 'shop_staff_added', ['shop' => $shop->name], ['seller', null], "shop_staff_added:{$staff->id}");

            return $staff;
        });
    }

    public function remove(SellerStaff $staff, User $owner): void
    {
        DB::transaction(function () use ($staff, $owner) {
            $shop = Seller::whereKey($staff->seller_id)->lockForUpdate()->firstOrFail();
            $this->assertOwner($shop, $owner);
            $userId = $staff->user_id;
            $staff->delete();
            Audit::record('seller.staff_removed', $shop, old: ['user_id' => $userId], actorId: $owner->id);
            $this->notifier->send([$userId], 'shop_staff_removed', ['shop' => $shop->name], null, "shop_staff_removed:{$staff->id}");
        });
    }

    private function assertOwner(Seller $shop, User $owner): void
    {
        if ($shop->user_id !== $owner->id || ! $shop->isActive()) {
            throw DomainRuleException::make('forbidden', 'Only the owner of an open shop can change its team.', 403);
        }
    }
}
