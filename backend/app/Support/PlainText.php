<?php

namespace App\Support;

/**
 * Plain text from the admin panel (policy pages, news articles), split the way the app shows it
 * (mobile PolicyBody): a blank line starts a paragraph; a short line without end punctuation,
 * alone or at the top of a paragraph, is a heading; lines starting with "•" are bullets.
 * The text is never treated as HTML; views escape every line.
 */
final class PlainText
{
    /** @return list<array{heading: ?string, lines: list<array{bullet: bool, text: string}>}> */
    public static function blocks(?string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\n\s*\n/u', str_replace("\r\n", "\n", (string) $text)) as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            if ($lines === []) {
                continue;
            }
            $heading = self::isHeading($lines[0]) ? array_shift($lines) : null;
            $blocks[] = [
                'heading' => $heading,
                'lines' => array_map(fn ($l) => str_starts_with($l, '•')
                    ? ['bullet' => true, 'text' => trim(mb_substr($l, 1))]
                    : ['bullet' => false, 'text' => $l], $lines),
            ];
        }

        return $blocks;
    }

    private static function isHeading(string $line): bool
    {
        return mb_strlen($line) <= 60 && ! preg_match('/[.:!?؟,،]$/u', $line) && ! str_starts_with($line, '•');
    }
}
