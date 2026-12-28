<?php

namespace App\Support;

/** Initials for a picture-less avatar: "Aram Karim" → "AK", "aram.karim" → "AK", "Net Smashers" → "NS". */
final class Initials
{
    public static function of(?string $name): string
    {
        // A leading tag such as "[Team]" is skipped; dots, dashes and underscores split words like spaces.
        $clean = preg_replace(['/^\[[^\]]*\]\s*/u', '/[._\-]+/u', '/[^\p{L}\p{N}\s]/u'], ['', ' ', ''], (string) $name);
        $words = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($words[0] ?? '?', 0, 2));
    }

    /** A small SVG picture with the initials, as a data: URL (no outside service). */
    public static function svgDataUri(?string $name): string
    {
        $text = htmlspecialchars(self::of($name), ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="#48484A"/><stop offset="1" stop-color="#2C2C2E"/></linearGradient></defs>'
            .'<rect width="64" height="64" rx="32" fill="url(#g)"/>'
            .'<text x="32" y="33" dy=".35em" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="24" font-weight="700" fill="#F5F5F7">'.$text.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
