<?php

namespace Tests\Feature\Site;

use App\Enums\TournamentStatus;
use App\Models\NewsArticle;
use App\Services\RegistrationService;
use Tests\TestCase;

/**
 * The website home page (/): public content for guests, the player's next tournament when
 * signed in, and nothing that is unpublished or private.
 */
class HomePageTest extends TestCase
{
    private function article(array $overrides = []): NewsArticle
    {
        $article = new NewsArticle(array_merge([
            'title' => 'Pilot weekend announced',
            'summary' => 'Short summary',
            'body' => 'Body text.',
            'category' => 'announcement',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ], $overrides));
        $article->save();

        return $article;
    }

    public function test_guests_see_open_tournaments_news_and_the_sign_up_prompt(): void
    {
        $open = $this->tournament(['name' => 'Open Padel Cup']);
        $featured = $this->article(['title' => 'Featured story', 'is_featured' => true]);
        $other = $this->article(['title' => 'Other story']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Open Padel Cup')
            ->assertSee(url('/tournaments/'.$open->slug), false)
            ->assertSee('Featured story')
            ->assertSee('Other story')
            ->assertSee(route('register'), false)
            ->assertSee(url('/news/'.$featured->slug), false)
            ->assertSee(url('/news/'.$other->slug), false)
            ->assertDontSee('Your next tournament')
            ->assertHeader('Vary', 'Accept-Language, Cookie');
    }

    public function test_drafts_unpublished_news_and_private_fields_never_reach_the_page(): void
    {
        $draft = $this->tournament(['name' => 'Secret Draft Cup'], TournamentStatus::Draft);
        $this->tournament(['name' => 'Visible Cup', 'lobby_details' => 'Room code 4471']);
        $this->article(['title' => 'Draft story', 'status' => 'draft', 'published_at' => null]);
        $this->article(['title' => 'Scheduled story', 'published_at' => now()->addDay()]);
        $player = $this->player(['email' => 'hidden-address@example.test', 'phone' => '+9647700000000']);

        $response = $this->get('/')->assertOk()->assertSee('Visible Cup');

        $response->assertDontSee('Secret Draft Cup')
            ->assertDontSee($draft->slug)
            ->assertDontSee('Room code 4471')
            ->assertDontSee('Draft story')
            ->assertDontSee('Scheduled story')
            ->assertDontSee('hidden-address@example.test')
            ->assertDontSee($player->phone);
    }

    public function test_signed_in_players_see_their_next_tournament_once(): void
    {
        $player = $this->player(['display_name' => 'Rana Player']);
        $tournament = $this->tournament(['name' => 'My Nine Ball Night'], TournamentStatus::RegistrationOpen);
        app(RegistrationService::class)->register($tournament, $player);

        $html = $this->actingAs($player, 'player')->get('/')
            ->assertOk()
            ->assertSee('Rana Player')
            ->assertSee('Your next tournament')
            ->assertSee('Reserved')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->getContent();

        // The open tournament is listed in the "Registration open" rail and the next-tournament card.
        $this->assertSame(2, substr_count($html, 'My Nine Ball Night'));
    }

    public function test_signed_in_players_without_entries_are_pointed_to_tournaments(): void
    {
        $player = $this->player();

        $this->actingAs($player, 'player')->get('/')
            ->assertOk()
            ->assertDontSee('Your next tournament')
            ->assertSee('Pick your sports');
    }

    public function test_arabic_home_renders_right_to_left(): void
    {
        $this->get('/?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl" data-theme="dark">', false)
            ->assertCookie('rivalo_locale', 'ar');
    }
}
