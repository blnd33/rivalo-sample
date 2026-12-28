<?php

namespace App\Providers\Filament;

use App\Enums\AdminNavigationGroup;
use App\Filament\Pages\Auth\AdminLogin;
use App\Filament\Widgets\NeedsAttention;
use App\Filament\Widgets\PlatformOverview;
use App\Filament\Widgets\PlayersPerSportChart;
use App\Filament\Widgets\RegistrationsChart;
use App\Filament\Widgets\StoreSalesChart;
use App\Http\Middleware\UseEnglishLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * RIVALO staff admin panel at /admin.
 *
 * Security: session auth + CSRF, access limited to verified staff (User::canAccessPanel), and
 * TOTP multi-factor authentication REQUIRED for every account (with recovery codes).
 * Authorization inside the panel uses the same policies as the API.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return self::brand($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(AdminLogin::class)
            ->passwordReset()
            ->profile(isSimple: false)
            ->multiFactorAuthentication(
                AppAuthentication::make()->brandName('RIVALO Admin')->recoverable(),
                isRequired: self::requiresMfa(),
            )
            ->brandName('RIVALO Admin')
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            // Keyed like Filament's enum groups, but labelled lazily so they follow the staff
            // member's language (the panel is configured before the request locale is known).
            ->navigationGroups(collect(AdminNavigationGroup::cases())
                ->mapWithKeys(fn (AdminNavigationGroup $group) => [
                    $group->name => NavigationGroup::make()->label(fn () => $group->getLabel()),
                ])
                ->all())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                NeedsAttention::class,
                PlatformOverview::class,
                RegistrationsChart::class,
                PlayersPerSportChart::class,
                StoreSalesChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // English only; persistent so Livewire requests (forms, tables, actions) stay in English.
            ->middleware([UseEnglishLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Two-step sign-in is required for staff and sellers. Production ignores the switch; on a
     * developer's machine RIVALO_REQUIRE_MFA=false skips enrolment (config/rivalo.php).
     */
    public static function requiresMfa(): bool
    {
        return app()->isProduction() || config('rivalo.require_staff_mfa', true);
    }

    /**
     * RIVALO look shared by the admin panel and the Seller Hub: navy and Arena Blue, dark mode and the
     * system font. The Seller Hub adds the language switch (languageSwitch()).
     */
    public static function brand(Panel $panel): Panel
    {
        return $panel
            ->brandLogo(fn () => new HtmlString(Blade::render('<x-wordmark :height="22" />')))
            ->brandLogoHeight('1.5rem')
            ->favicon(asset('favicon.svg'))
            ->defaultThemeMode(ThemeMode::Dark)
            ->font('RIVALO System', provider: LocalFontProvider::class)
            ->colors([
                'primary' => self::brandPalette(),
                'gray' => self::neutralGrayPalette(),
                'success' => Color::hex('#35D07F'),
                'warning' => Color::hex('#FFBF47'),
                'danger' => Color::hex('#FF626D'),
                'info' => Color::hex('#4DA3FF'),
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.theme'));
    }

    /**
     * English / Arabic switch for the Seller Hub (Arabic switches the panel to right-to-left).
     * The staff admin panel is English only, so only the Seller Hub adds this.
     */
    public static function languageSwitch(Panel $panel): Panel
    {
        return $panel
            ->userMenuItems([
                Action::make('language')
                    ->label(fn () => app()->getLocale() === 'ar' ? 'English' : 'العربية')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn () => route('admin.language', app()->getLocale() === 'ar' ? 'en' : 'ar')),
            ])
            ->renderHook(PanelsRenderHook::SIMPLE_PAGE_END, fn () => view('filament.language-switch'));
    }

    /**
     * Filament renders dark mode from the gray palette: 950 = page background, 900 = cards.
     * Mapped onto the RIVALO navy tokens (design-system/tokens.json, Arena Blue).
     *
     * @return array<int, string>
     */
    private static function neutralGrayPalette(): array
    {
        $hex = [
            50 => '#F2F5FF', 100 => '#E1E7F5', 200 => '#C5CEE3', 300 => '#A9B4CC', 400 => '#8390AB',
            500 => '#5F6D8C', 600 => '#3A4768', 700 => '#2A3656', 800 => '#1D2842', 900 => '#111A2E', 950 => '#060A16',
        ];

        return array_map(fn (string $c) => Color::convertToOklch($c), $hex);
    }

    /**
     * Brand blue (Arena Blue): 500 = #3478FF (accent, links), 600 = #2763E6 (filled buttons,
     * white text), 700 = #1D4DB8 (pressed). Lighter shades are only used for light-mode tints.
     *
     * @return array<int, string>
     */
    private static function brandPalette(): array
    {
        $hex = [
            50 => '#EEF4FF', 100 => '#DCE8FF', 200 => '#B9D1FF', 300 => '#8DB7FF', 400 => '#5B8FFF',
            500 => '#3478FF', 600 => '#2763E6', 700 => '#1D4DB8', 800 => '#173C8C', 900 => '#112B63', 950 => '#0A1A3D',
        ];

        return array_map(fn (string $c) => Color::convertToOklch($c), $hex);
    }
}
