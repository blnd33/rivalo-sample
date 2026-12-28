<?php

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AuthController;
use App\Http\Controllers\Site\FollowController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\InboxController;
use App\Http\Controllers\Site\InviteController;
use App\Http\Controllers\Site\LanguageController;
use App\Http\Controllers\Site\MatchController;
use App\Http\Controllers\Site\MatchResultController;
use App\Http\Controllers\Site\MyTeamsController;
use App\Http\Controllers\Site\MyTournamentsController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\OnboardingController;
use App\Http\Controllers\Site\OrderController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PartnerController;
use App\Http\Controllers\Site\ProfileController;
use App\Http\Controllers\Site\RankingsController;
use App\Http\Controllers\Site\RefereeController;
use App\Http\Controllers\Site\RegistrationController;
use App\Http\Controllers\Site\SellController;
use App\Http\Controllers\Site\SettingsController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\StoreController;
use App\Http\Controllers\Site\TeamController;
use App\Http\Controllers\Site\TeamManageController;
use App\Http\Controllers\Site\ThemeController;
use App\Http\Controllers\Site\TournamentController;
use App\Http\Controllers\Site\VenueController;
use App\Http\Controllers\Site\VerificationController;
use App\Http\Controllers\Web\AccountLinkController;
use App\Http\Middleware\SetAdminLocale;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Search engines. Outside the 'site' group: no session or cookies needed.
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

/*
|--------------------------------------------------------------------------
| Player website (docs/superpowers/specs/2026-12-15-website-pivot-design.md)
|--------------------------------------------------------------------------
| Server-rendered pages on the "player" session guard ('site' middleware group, bootstrap/app.php).
| Every action calls the same services and policies as the app's API; public pages show only what
| the API's whitelisted Resources show.
*/
Route::middleware('site')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/offline', [PageController::class, 'offline'])->name('offline');
    Route::post('/language', LanguageController::class)->middleware('throttle:30,1')->name('language');
    Route::post('/theme', ThemeController::class)->middleware('throttle:30,1')->name('theme');

    // Tournaments: list, a tournament's page and its fixtures. Public; drafts answer 404.
    Route::get('/tournaments', [TournamentController::class, 'index'])->name('tournaments.index');
    Route::get('/tournaments/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');
    Route::get('/tournaments/{tournament}/fixtures', [TournamentController::class, 'fixtures'])->name('tournaments.fixtures');
    Route::get('/tournaments/{tournament}/photos', [TournamentController::class, 'photos'])->name('tournaments.photos');
    Route::get('/tournaments/{tournament}/photos/{photo}', [TournamentController::class, 'photo'])->whereNumber('photo')->name('tournaments.photo');
    Route::get('/tournaments/{tournament}/tv', [TournamentController::class, 'tv'])->name('tournaments.tv');
    Route::get('/tournaments/{tournament}/calendar.ics', [TournamentController::class, 'calendar'])->name('tournaments.calendar');

    // Matches, rankings, teams and player profiles. Public; same whitelists and privacy rules as the app.
    Route::get('/matches/{match}', [MatchController::class, 'show'])->whereNumber('match')->name('matches.show');
    Route::get('/rankings', RankingsController::class)->name('rankings');
    Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
    Route::get('/venues/{venue:slug}', [VenueController::class, 'show'])->name('venues.show');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/u/{username}', [ProfileController::class, 'show'])->where('username', '[A-Za-z0-9_.]+')->name('profile.show');
    Route::get('/join/{code}', [InviteController::class, 'join'])->where('code', '[A-Za-z0-9]{4,16}')->middleware('throttle:60,1')->name('invite');
    Route::get('/u/{username}/stats', [ProfileController::class, 'stats'])->where('username', '[A-Za-z0-9_.]+')->name('profile.stats');
    Route::get('/u/{a}/vs/{b}', [ProfileController::class, 'headToHead'])->where(['a' => '[A-Za-z0-9_.]+', 'b' => '[A-Za-z0-9_.]+'])->name('profile.h2h');

    // News and policy pages. Public; only published text for the reader's language.
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{article:slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/legal/{slug}', [PageController::class, 'legal'])->where('slug', '[a-z0-9-]+')->name('legal.show');

    // Store (Phase 5): behind store_enabled; shops also behind marketplace_enabled.
    Route::get('/store', [StoreController::class, 'index'])->name('store.index');
    Route::get('/store/p/{product:slug}', [StoreController::class, 'product'])->name('store.product');
    Route::get('/store/rivalo', [StoreController::class, 'official'])->name('store.official');
    Route::get('/store/s/{seller:slug}', [StoreController::class, 'shop'])->name('store.shop');
    Route::get('/sell', [SellController::class, 'show'])->name('sell');

    // Profile tab: what an account unlocks when signed out, the account when signed in.
    Route::get('/me', [AccountController::class, 'show'])->name('me');

    Route::middleware('guest:player')->group(function () {
        Route::get('/sign-in', [AuthController::class, 'showSignIn'])->name('login');
        Route::post('/sign-in', [AuthController::class, 'signIn'])->middleware('throttle:auth-login');
        Route::get('/sign-up', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/sign-up', [AuthController::class, 'register'])->middleware('throttle:auth-register');
        Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:auth-email')->name('password.email');
    });

    Route::middleware('auth:player')->group(function () {
        Route::post('/sign-out', [AuthController::class, 'signOut'])->name('logout');
        Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
        Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
            ->middleware('throttle:auth-email')->name('verification.send');
        Route::get('/welcome/sports', [OnboardingController::class, 'edit'])->name('onboarding.sports');

        // Tournament registration (same rules as the app: RegistrationService).
        Route::get('/tournaments/{tournament}/register', [RegistrationController::class, 'create'])->name('tournaments.register');
        Route::post('/tournaments/{tournament}/register', [RegistrationController::class, 'store'])->middleware('throttle:20,1');
        Route::post('/tournaments/{tournament}/partners', [PartnerController::class, 'store'])->middleware('throttle:10,1')->name('partners.store');
        Route::delete('/partners/{partnerRequest}', [PartnerController::class, 'destroy'])->whereNumber('partnerRequest')->middleware('throttle:20,1')->name('partners.destroy');
        Route::post('/partners/{partnerRequest}/reply', [PartnerController::class, 'reply'])->whereNumber('partnerRequest')->middleware('throttle:20,1')->name('partners.reply');
        Route::delete('/partners/{partnerRequest}/reply', [PartnerController::class, 'withdraw'])->whereNumber('partnerRequest')->middleware('throttle:20,1');
        Route::post('/partners/replies/{reply}/accept', [PartnerController::class, 'accept'])->whereNumber('reply')->middleware('throttle:20,1')->name('partners.accept');
        Route::post('/partners/replies/{reply}/decline', [PartnerController::class, 'decline'])->whereNumber('reply')->middleware('throttle:20,1')->name('partners.decline');
        Route::post('/tournaments/{tournament}/mvp', [TournamentController::class, 'voteMvp'])->middleware('throttle:20,1')->name('tournaments.mvp');
        Route::post('/me/entries/{entry}/cancel', [RegistrationController::class, 'cancel'])->middleware('throttle:20,1')->name('entries.cancel');
        Route::post('/store/bag', [StoreController::class, 'add'])->middleware('throttle:60,1')->name('store.bag.add');
        Route::post('/store/alerts/{variant}', [StoreController::class, 'alert'])->whereNumber('variant')->middleware('throttle:30,1')->name('store.alerts.store');
        Route::delete('/store/alerts/{variant}', [StoreController::class, 'cancelAlert'])->whereNumber('variant')->middleware('throttle:30,1')->name('store.alerts.destroy');
        Route::get('/me/bag', [OrderController::class, 'bag'])->name('bag');
        Route::post('/me/bag/{variant}', [OrderController::class, 'updateBag'])->middleware('throttle:60,1')->name('bag.update');
        Route::get('/me/checkout', [OrderController::class, 'checkout'])->name('checkout');
        Route::post('/me/checkout', [OrderController::class, 'placeOrder'])->middleware('throttle:orders');
        Route::get('/me/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/me/orders/{order:number}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/me/orders/{order:number}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:20,1')->name('orders.cancel');
        Route::put('/welcome/sports', [OnboardingController::class, 'update']);
        Route::post('/sell', [SellController::class, 'apply'])->middleware('throttle:6,1');
        Route::post('/sell/withdraw', [SellController::class, 'withdraw'])->middleware('throttle:6,1')->name('sell.withdraw');

        // Account settings (same rules as the app's /api/v1/me routes).
        Route::get('/me/settings', [SettingsController::class, 'show'])->name('me.settings');
        Route::put('/me/profile', [SettingsController::class, 'updateProfile'])->middleware('throttle:30,1')->name('me.profile');
        Route::post('/me/photo', [SettingsController::class, 'uploadPhoto'])->middleware('throttle:10,1')->name('me.photo');
        Route::delete('/me/photo', [SettingsController::class, 'removePhoto'])->middleware('throttle:10,1');
        Route::put('/me/privacy', [SettingsController::class, 'updatePrivacy'])->middleware('throttle:30,1')->name('me.privacy');
        Route::put('/me/notifications', [SettingsController::class, 'updateNotifications'])->middleware('throttle:30,1')->name('me.notifications');
        Route::put('/me/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:6,1')->name('me.password');
        Route::post('/me/delete', [SettingsController::class, 'requestDeletion'])->middleware('throttle:6,1')->name('me.delete');
        Route::post('/me/delete/cancel', [SettingsController::class, 'cancelDeletion'])->middleware('throttle:6,1')->name('me.delete.cancel');

        // Teams (same rules as the app: TeamService and TeamPolicy). Changing a team needs a
        // verified email, as in the app.
        // Courtside scoring for tournament staff (RefereeController; ResultService rules).
        Route::get('/referee', [RefereeController::class, 'index'])->name('referee');
        Route::get('/referee/matches/{match}', [RefereeController::class, 'show'])->whereNumber('match')->name('referee.match');
        Route::post('/referee/matches/{match}', [RefereeController::class, 'score'])->whereNumber('match')->middleware('throttle:60,1')->name('referee.score');
        Route::post('/referee/results/{result}/approve', [RefereeController::class, 'approve'])->whereNumber('result')->middleware('throttle:60,1')->name('referee.approve');
        Route::post('/referee/tournaments/{tournament}/message', [RefereeController::class, 'message'])->middleware('throttle:10,1')->name('referee.message');
        Route::post('/referee/results/{result}/reject', [RefereeController::class, 'reject'])->whereNumber('result')->middleware('throttle:60,1')->name('referee.reject');
        Route::post('/matches/{match}/result', [MatchResultController::class, 'submit'])->whereNumber('match')->middleware('throttle:uploads')->name('matches.result');
        Route::post('/matches/{match}/dispute', [MatchResultController::class, 'dispute'])->whereNumber('match')->middleware('throttle:uploads')->name('matches.dispute');
        Route::get('/me/inbox', [InboxController::class, 'index'])->name('inbox');
        Route::get('/me/invite', [InviteController::class, 'show'])->name('me.invite');
        Route::get('/me/following', [FollowController::class, 'index'])->name('me.following');
        Route::post('/follow/{type}/{key}', [FollowController::class, 'store'])->where(['type' => 'player|team', 'key' => '[A-Za-z0-9_.-]+'])->middleware('throttle:60,1')->name('follow');
        Route::delete('/follow/{type}/{key}', [FollowController::class, 'destroy'])->where(['type' => 'player|team', 'key' => '[A-Za-z0-9_.-]+'])->middleware('throttle:60,1');
        Route::post('/me/inbox/read-all', [InboxController::class, 'readAll'])->middleware('throttle:30,1')->name('inbox.read-all');
        Route::post('/me/inbox/{id}', [InboxController::class, 'open'])->whereNumber('id')->middleware('throttle:120,1')->name('inbox.open');
        Route::get('/me/tournaments', [MyTournamentsController::class, 'index'])->name('me.tournaments');
        Route::get('/me/tournaments/{entry}', [MyTournamentsController::class, 'ticket'])->whereNumber('entry')->name('me.ticket');
        Route::get('/me/teams', [MyTeamsController::class, 'index'])->name('me.teams');
        Route::get('/teams/{team}/manage', [TeamManageController::class, 'show'])->name('teams.manage');
        Route::middleware(['verified', 'throttle:30,1'])->group(function () {
            Route::post('/me/teams', [MyTeamsController::class, 'store'])->name('me.teams.store');
            Route::post('/me/invitations/{invitation}/accept', [MyTeamsController::class, 'accept'])->name('invitations.accept');
            Route::post('/me/invitations/{invitation}/decline', [MyTeamsController::class, 'decline'])->name('invitations.decline');
            Route::post('/me/captain-transfers/{transfer}', [MyTeamsController::class, 'respondTransfer'])->name('captain-transfers.respond');
            Route::put('/teams/{team}/name', [TeamManageController::class, 'rename'])->name('teams.rename');
            Route::post('/teams/{team}/logo', [TeamManageController::class, 'logo'])->name('teams.logo');
            Route::post('/teams/{team}/invitations', [TeamManageController::class, 'invite'])->name('teams.invite');
            Route::delete('/teams/{team}/invitations/{invitation}', [TeamManageController::class, 'revoke'])->name('teams.invitations.revoke');
            Route::put('/teams/{team}/members/{member}', [TeamManageController::class, 'changeRole'])->whereNumber('member')->name('teams.members.role');
            Route::delete('/teams/{team}/members/{member}', [TeamManageController::class, 'remove'])->whereNumber('member')->name('teams.members.remove');
            Route::post('/teams/{team}/captain-transfer', [TeamManageController::class, 'transfer'])->name('teams.transfer');
            Route::delete('/teams/{team}/captain-transfer/{transfer}', [TeamManageController::class, 'cancelTransfer'])->name('teams.transfer.cancel');
            Route::post('/teams/{team}/disband', [TeamManageController::class, 'disband'])->name('teams.disband');
            Route::post('/teams/{team}/leave', [TeamManageController::class, 'leave'])->name('teams.leave');
        });
    });

    // Links opened from emails. They work in any browser without being signed in there.
    Route::get('/email/verify/{id}/{hash}', [AccountLinkController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::get('/reset-password/{token}', [AccountLinkController::class, 'showResetForm'])
        ->middleware('throttle:20,1')
        ->name('password.reset');

    Route::post('/reset-password', [AccountLinkController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

// Seller Hub language switch (English / Arabic). Only changes the caller's own preference.
// The staff admin panel is English only.
Route::get('/admin-language/{locale}', function (Request $request, string $locale) {
    $request->session()->put(SetAdminLocale::SESSION_KEY, $locale);
    $request->user()?->forceFill(['admin_locale' => $locale])->save();

    $back = url()->previous();

    // Back to the Seller Hub page it was chosen on.
    return redirect()->to(str_starts_with($back, url('/seller')) ? $back : url('/seller'));
})->whereIn('locale', Locales::ADMIN)->middleware('throttle:30,1')->name('admin.language');
