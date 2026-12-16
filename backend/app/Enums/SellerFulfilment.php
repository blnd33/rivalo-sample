<?php

namespace App\Enums;

/**
 * Who hands a shop's orders to customers (decision D22).
 * Shop: the shop delivers or hands over, collects the cash and owes RIVALO its commission.
 * Rivalo: the shop's stock is kept and sold by RIVALO, which owes the shop its share (consignment).
 */
enum SellerFulfilment: string
{
    use EnumHelpers;

    case Shop = 'shop';
    case Rivalo = 'rivalo';

    public function label(): string
    {
        return match ($this) {
            self::Shop => __('The shop delivers'),
            self::Rivalo => __('RIVALO sells the stock'),
        };
    }
}
