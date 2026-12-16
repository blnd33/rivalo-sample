<?php

namespace App\Enums;

/**
 * Seller statement lines. Positive amounts: RIVALO owes the shop more; negative: the shop owes more.
 *
 * Shops whose stock RIVALO sells: Sale (a completed, paid order line, item value minus commission),
 * Return (a returned item after the sale was counted) and Payout (money RIVALO paid the shop).
 * Shops that deliver their own orders: Commission (RIVALO's share of a completed sale the shop was
 * paid for), Subscription (the monthly fee) and Payment (money the shop paid RIVALO).
 * Adjustment: a correction staff record with a reason, for either kind of shop.
 */
enum SellerLedgerType: string
{
    use EnumHelpers;

    case Sale = 'sale';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case Payout = 'payout';
    case Commission = 'commission';
    case Subscription = 'subscription';
    case Payment = 'payment';
}
