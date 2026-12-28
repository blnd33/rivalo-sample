<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Website appearance: light, dark, or the device's own setting (system). Saved per device in a
 * cookie, like the language; the page carries it as <html data-theme="..."> so there is no flash.
 */
final class Theme
{
    public const COOKIE = 'rivalo_theme';

    public const OPTIONS = ['light', 'dark', 'system'];

    /** Dark is the RIVALO look, so it stays the default until a player picks something else. */
    public const DEFAULT = 'dark';

    public static function current(?Request $request = null): string
    {
        $value = ($request ?? request())->cookie(self::COOKIE);

        return is_string($value) && in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }

    /** Browser bar color for each theme. */
    public const BAR = ['dark' => '#060A16', 'light' => '#F2F5FA'];
}
