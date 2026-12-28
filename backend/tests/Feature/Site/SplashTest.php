<?php

namespace Tests\Feature\Site;

use Tests\TestCase;

/** The "Face-off" opening screen and the page-change line on the website. */
class SplashTest extends TestCase
{
    public function test_pages_carry_the_opening_screen_and_the_page_change_line(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="rv-splash" aria-hidden="true"', false)
            ->assertSee('id="rv-progress" aria-hidden="true"', false)
            // Shown once per visit: decided in the head, before the first paint.
            ->assertSee("sessionStorage.getItem('rivalo.opened')", false);
    }

    public function test_the_page_content_is_rendered_under_it_for_search_engines_and_previews(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Your game. Your rival.')
            ->assertSee('<meta property="og:title"', false);
    }
}
