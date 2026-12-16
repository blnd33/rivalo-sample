<?php

namespace Tests\Unit;

use App\Support\Locales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalesTest extends TestCase
{
    /** @return array<string, array{0: ?string, 1: string}> */
    public static function headers(): array
    {
        return [
            'missing header' => [null, 'en'],
            'empty header' => ['', 'en'],
            'english' => ['en-US,en;q=0.9', 'en'],
            'arabic with region' => ['ar-IQ,ar;q=0.9,en;q=0.5', 'ar'],
            'kurmanji code' => ['kmr', 'kmr'],
            'generic kurdish maps to kurmanji' => ['ku-Latn-IQ', 'kmr'],
            'unsupported first, supported later' => ['fr-FR,de;q=0.8,ar;q=0.5', 'ar'],
            'only unsupported languages' => ['fr,de', 'en'],
            'underscore form' => ['ar_IQ', 'ar'],
        ];
    }

    #[DataProvider('headers')]
    public function test_it_picks_the_best_supported_language(?string $header, string $expected): void
    {
        $this->assertSame($expected, Locales::fromAcceptLanguage($header));
    }

    public function test_admin_languages_are_a_subset_of_app_languages(): void
    {
        $this->assertSame([], array_diff(Locales::ADMIN, Locales::APP));
        $this->assertSame(Locales::APP, array_keys(Locales::NATIVE_NAMES));
    }
}
