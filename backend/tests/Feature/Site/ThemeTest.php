<?php

namespace Tests\Feature\Site;

use App\Support\Theme;
use Tests\TestCase;

/** Light, dark or system appearance for the website, saved per device in a cookie. */
class ThemeTest extends TestCase
{
    public function test_pages_are_dark_until_a_player_picks_another_look(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-theme="dark"', false)
            ->assertSee('<meta name="color-scheme" content="dark">', false);
    }

    public function test_picking_light_or_system_saves_it_and_returns_to_the_same_page(): void
    {
        $this->from('/tournaments')
            ->post(route('theme'), ['theme' => 'light'])
            ->assertRedirect('/tournaments')
            ->assertCookie(Theme::COOKIE, 'light');

        $this->withCookie(Theme::COOKIE, 'light')->get('/')
            ->assertSee('data-theme="light"', false)
            ->assertSee('content="#F2F5FA"', false);

        // System follows the device: both bar colors are offered, one per device setting.
        $this->withCookie(Theme::COOKIE, 'system')->get('/')
            ->assertSee('data-theme="system"', false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false);
    }

    public function test_unknown_values_are_refused_and_ignored(): void
    {
        $this->post(route('theme'), ['theme' => 'neon'])->assertSessionHasErrors('theme');

        $this->withCookie(Theme::COOKIE, 'neon')->get('/')->assertSee('data-theme="dark"', false);
    }

    public function test_the_picker_is_in_the_header_menu_with_the_current_choice_marked(): void
    {
        $page = $this->withCookie(Theme::COOKIE, 'system')->get('/')->assertSee(__('Appearance'))->getContent();

        $this->assertMatchesRegularExpression('/value="system"[^>]*aria-current="true"/', $page);
        $this->assertDoesNotMatchRegularExpression('/value="dark"[^>]*aria-current="true"/', $page);
    }
}
