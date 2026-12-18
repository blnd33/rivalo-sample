<?php

namespace Tests\Feature\Site;

use App\Enums\RoleName;
use App\Enums\SellerApplicationStatus;
use App\Models\FeatureFlag;
use App\Models\Page;
use App\Models\SellerApplication;
use App\Services\PageService;
use App\Services\SellerService;
use App\Support\FeatureFlags;
use Tests\TestCase;

/** Website "Sell on RIVALO": landing, application, status, withdrawal (Milestone 9). */
class SellPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->flags(true, true);
    }

    private function flags(bool $store, bool $marketplace): void
    {
        FeatureFlag::where('key', FeatureFlags::STORE)->update(['enabled' => $store]);
        FeatureFlag::where('key', FeatureFlags::MARKETPLACE)->update(['enabled' => $marketplace]);
        FeatureFlags::flush();
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'Goal Line Sports',
            'contact_phone' => '+964 750 222 3344',
            'city' => 'Erbil',
            'categories' => ['jerseys', 'equipment'],
            'description' => 'Football jerseys and training equipment, shop in the city centre.',
            'link' => 'instagram.com/goalline',
            'terms' => '1',
        ], $overrides);
    }

    public function test_the_page_is_closed_with_the_marketplace_and_shows_no_fee_amounts(): void
    {
        $this->flags(true, false);
        $this->get('/sell')->assertNotFound();
        $this->actingAs($this->player(), 'player')->post('/sell', $this->form())->assertNotFound();

        $this->flags(true, true);
        auth('player')->logout();
        $this->get('/sell')->assertOk()
            ->assertSee('Sell on RIVALO')
            ->assertSee('A monthly subscription')
            ->assertSee('Sign in to apply')
            ->assertSee('return=%2Fsell', false)
            ->assertDontSee('name="business_name"', false);
        $this->get('/store')->assertSee(route('sell'), false);
    }

    public function test_a_player_applies_sees_the_status_and_can_withdraw(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->get('/sell')->assertOk()->assertSee('name="business_name"', false)->assertSee('Send application');

        // Terms and categories are required; nothing is created.
        $this->post('/sell', $this->form(['terms' => null, 'categories' => []]))
            ->assertSessionHasErrors(['terms', 'categories']);
        $this->post('/sell', $this->form(['contact_phone' => 'call me']))->assertSessionHasErrors('contact_phone');
        $this->assertSame(0, SellerApplication::count());

        $this->post('/sell', $this->form())->assertRedirect(route('sell'))->assertSessionHas('status');
        $application = SellerApplication::where('user_id', $player->id)->sole();
        $this->assertSame(SellerApplicationStatus::Pending, $application->status);
        $this->assertSame('jerseys,equipment', $application->categories);

        $this->get('/sell')->assertOk()->assertSee('Under review')->assertSee('Goal Line Sports')
            ->assertSee('Withdraw application')->assertDontSee('name="business_name"', false);

        // A second application while one is under review is refused by the service.
        $this->post('/sell', $this->form())->assertSessionHasErrors('apply');
        $this->assertSame(1, SellerApplication::count());

        $this->post('/sell/withdraw')->assertRedirect(route('sell'));
        $this->assertSame(SellerApplicationStatus::Withdrawn, $application->fresh()->status);
        $this->get('/sell')->assertSee('name="business_name"', false);
    }

    public function test_unverified_players_cannot_apply_and_guests_are_sent_to_sign_in(): void
    {
        $this->post('/sell', $this->form())->assertRedirect(route('login'));

        $player = $this->player(['email_verified_at' => null]);
        $this->actingAs($player, 'player')->get('/sell')->assertOk()->assertSee('Verify your email address before applying.');
        $this->post('/sell', $this->form())->assertSessionHasErrors('apply');
        $this->assertSame(0, SellerApplication::count());
    }

    public function test_rejected_applicants_see_the_reason_and_sellers_see_their_shop(): void
    {
        $manager = $this->staff(RoleName::StoreManager);
        $player = $this->player();
        $service = app(SellerService::class);
        $first = $service->apply($player, $this->form());
        $service->reject($first, $manager, 'Please send a photo of the shop front.');

        $this->actingAs($player, 'player')->get('/sell')->assertOk()
            ->assertSee('Your last application was not approved.')
            ->assertSee('Please send a photo of the shop front.')
            ->assertSee('name="business_name"', false);

        $second = $service->apply($player, $this->form());
        $service->approve($second, $manager, [
            'name' => 'Goal Line Sports', 'commission_bps' => 1000, 'agreement_reference' => 'AGR-7',
            'verification_note' => 'Visited the shop.', 'identity_checked' => true,
        ]);

        $this->get('/sell')->assertOk()
            ->assertSee('You already have a shop on RIVALO.')
            ->assertSee(url('/seller'), false)
            ->assertDontSee('name="business_name"', false);
        $this->get('/me')->assertSee(route('sell'), false);
    }

    public function test_seller_terms_are_linked_once_published_and_the_page_is_in_the_sitemap(): void
    {
        $this->get('/sell')->assertDontSee('/legal/seller-terms', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('sell'), false);

        $page = Page::where('slug', Page::SELLER_TERMS)->firstOrFail();
        app(PageService::class)->publish($page, $this->staff(RoleName::ContentEditor), 'Draft seller terms for the pilot.');
        $this->get('/sell')->assertSee(route('legal.show', Page::SELLER_TERMS), false)->assertSee('Read the terms for selling on RIVALO');

        $this->flags(true, false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee(route('sell'), false);
    }
}
