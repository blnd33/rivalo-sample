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
     * RIVALO look shared by the admin panel and the Seller Hub: black and red, dark mode and the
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
                'primary' => self::redPalette(),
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
     * Mapped onto the RIVALO neutral tokens (design-system/tokens.json): black background,
     * near-black surfaces.
     *
     * @return array<int, string>
     */
    private static function neutralGrayPalette(): array
    {
        $hex = [
            50 => '#F5F5F5', 100 => '#E8E8E8', 200 => '#CFCFCF', 300 => '#B8B8B8', 400 => '#8F8F8F',
            500 => '#666666', 600 => '#404040', 700 => '#2B2B2B', 800 => '#1F1F1F', 900 => '#141414', 950 => '#000000',
        ];

        return array_map(fn (string $c) => Color::convertToOklch($c), $hex);
    }

    /**
     * Brand red from the RIVALO palette: 500 = red #FF0000 (accent), 600 = crimson #BC0202
     * (filled buttons, white text), 700 = maroon #830000 (pressed). Lighter shades are only
     * used by Filament for tints in light mode.
     *
     * @return array<int, string>
     */
    private static function redPalette(): array
    {
        $hex = [
            50 => '#FFF0F0', 100 => '#FFDCDC', 200 => '#FFB3B3', 300 => '#FF7A7A', 400 => '#FF3B3B',
            500 => '#FF0000', 600 => '#BC0202', 700 => '#830000', 800 => '#5C0000', 900 => '#3D0000', 950 => '#240000',
        ];

        return array_map(fn (string $c) => Color::convertToOklch($c), $hex);
    }
}
