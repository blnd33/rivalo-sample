<?php

namespace App\Enums;

/** Where the customer placed the order. "whatsapp": placed on the website, then sent to the shop on WhatsApp. */
enum OrderChannel: string
{
    use EnumHelpers;

    case App = 'app';
    case Website = 'website';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::App => __('App'),
            self::Website => __('Website'),
            self::WhatsApp => __('WhatsApp'),
        };
    }
}
