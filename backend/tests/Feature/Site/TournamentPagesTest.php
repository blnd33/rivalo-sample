<?php

namespace Tests\Feature\Site;

use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Models\Sponsor;
use App\Models\TournamentMatch;
use App\Services\FixtureService;
use App\Services\RegistrationService;
use App\Services\ResultService;
use App\Services\TournamentService;
use App\Services\VenueService;
use Tests\TestCase;

/**
 * Public tournament pages on the website: list, tournament page and fixtures. They work signed
 * out, never show drafts or private fields, and show the signed-in player their own entry.
 */
class TournamentPagesTest extends TestCase
{
    public function test_the_list_shows_public_tournaments_and_filters_by_sport_and_open_registration(): void
    {
        $cue = $this->tournament(['name' => 'Cue Open Night']);
        $this->tournament(['name' => 'Padel Weekend', 'discipline' => 'doubles'], TournamentStatus::Published);
        $this->tournament(['name' => 'Hidden Draft'], TournamentStatus::Draft);

        $this->get('/tournaments')->assertOk()
            ->assertSee('Cue Open Night')
            ->assertSee('Padel Weekend')
            ->assertSee(route('tournaments.show', $cue->slug), false)
            ->assertDontSee('Hidden Draft');

        $this->get('/tournaments?sport=padel')->assertOk()->assertSee('Padel Weekend')->assertDontSee('Cue Open Night');
        $this->get('/tournaments?open=1')->assertOk()->assertSee('Cue Open Night')->assertDontSee('Padel Weekend');
        $this->get('/tournaments?scope=past')->assertOk()->assertDontSee('Cue Open Night');
    }

    public function test_personal_lists_need_an_account(): void
    {
        $this->get('/tournaments?scope=mine')->assertRedirect(route('login'));
        $this->get('/tournaments?scope=for_me')->assertRedirect(route('login'));

        $player = $this->player();
        $mine = $this->tournament(['name' => 'Entered Cup']);
        $this->tournament(['name' => 'Other Cup']);
        app(RegistrationService::class)->register($mine, $player);

        $this->actingAs($player, 'player')->get('/tournaments?scope=mine')
            ->assertOk()->assertSee('Entered Cup')->assertDontSee('Other Cup');
    }

    public function test_guests_see_the_tournament_page_without_private_fields(): void
    {
        $t = $this->tournament([
            'name' => 'Spring 9-Ball',
            'description' => 'Bring your own cue.',
            'rules' => 'Race to 5.',
            'venue_name' => 'Hall One',
            'lobby_details' => 'Door code 7731',
        ]);
        $player = $this->player(['display_name' => 'Ana Entrant', 'email' => 'ana-private@example.test']);
        app(RegistrationService::class)->register($t, $player);
        Sponsor::create(['name' => 'Shown Sponsor', 'slug' => 'shown-sponsor', 'is_public' => true, 'status' => 'active', 'contact_email' => 'sponsor-private@example.test'])
            ->contributions()->create(['tournament_id' => $t->id, 'type' => 'cash', 'committed_minor' => 7_654_321, 'currency' => 'IQD', 'status' => 'pledged']);

        $html = $this->get("/tournaments/{$t->slug}")->assertOk()
            ->assertSee('Spring 9-Ball')
            ->assertSee('Bring your own cue.')
            ->assertSee('Race to 5.')
            ->assertSee('Hall One')
            ->assertSee('Ana Entrant')
            ->assertSee('Shown Sponsor')
            ->assertSee('<meta property="og:title" content="Spring 9-Ball">', false)
            // Sign-in and sign-up bring the player back to this tournament.
            ->assertSee(route('register', ['return' => "/tournaments/{$t->slug}"]), false)
            ->getContent();

        foreach (['Door code 7731', 'ana-private@example.test', 'sponsor-private@example.test', '7654321', '7,654', $player->phone] as $private) {
            $this->assertStringNotContainsString($private, $html);
        }
    }

    public function test_drafts_answer_not_found(): void
    {
        $draft = $this->tournament(['name' => 'Secret'], TournamentStatus::Draft);

        $this->get("/tournaments/{$draft->slug}")->assertNotFound();
        $this->get("/tournaments/{$draft->slug}/fixtures")->assertNotFound();
    }

    public function test_signed_in_players_see_their_own_registration(): void
    {
        $player = $this->player();
        $t = $this->tournament(['max_entrants' => 2, 'min_entrants' => 2]);
        app(RegistrationService::class)->register($t, $this->player());
        app(RegistrationService::class)->register($t, $this->player());
        app(RegistrationService::class)->register($t, $player);

        $this->actingAs($player, 'player')->get("/tournaments/{$t->slug}")->assertOk()
            ->assertSee('Your registration')
            ->assertSee('Waitlist #1')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_fixtures_show_published_matches_standings_and_the_players_own_side(): void
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $referee = $this->staff(RoleName::Referee);
        $t = $this->tournament(['format' => 'round_robin', 'max_entrants' => 8, 'min_entrants' => 2], organizer: $organizer);
        app(TournamentService::class)->assignStaff($t, $referee, $admin, StaffRole::Referee);

        $players = collect(range(1, 4))->map(fn ($i) => $this->player(['display_name' => "Fixture Player {$i}"]));
        foreach ($players as $p) {
            app(VenueService::class)->checkIn(app(RegistrationService::class)->register($t->fresh(), $p), $organizer);
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $admin, TournamentStatus::RegistrationClosed);

        // A drawn but unpublished stage stays hidden.
        app(FixtureService::class)->generate($t, $organizer);
        $this->get("/tournaments/{$t->slug}/fixtures")->assertOk()->assertSee('No fixtures yet')->assertDontSee('Fixture Player 1');
        $this->get("/tournaments/{$t->slug}")->assertOk()->assertDontSee(route('tournaments.fixtures', $t->slug), false);

        app(FixtureService::class)->publish($t, $organizer);
        $match = TournamentMatch::where('tournament_id', $t->id)->orderBy('round')->orderBy('position')->first();
        app(ResultService::class)->submit($match, $referee, ['outcome' => 'normal', 'slot1' => 5, 'slot2' => 2, 'approve' => true]);

        $this->get("/tournaments/{$t->slug}")->assertOk()->assertSee(route('tournaments.fixtures', $t->slug), false);
        $this->get("/tournaments/{$t->slug}/fixtures")->assertOk()
            ->assertSee('Fixture Player 1')
            ->assertSee('Round 1')
            ->assertSee('Pts');

        // Signed in: the same page marks the player's matches (regression: no lazy loading per match).
        $mine = $match->participants()->where('slot', 1)->first()->entry->activeMembers()->first()->user;
        $this->actingAs($mine, 'player')->get("/tournaments/{$t->slug}/fixtures")->assertOk()->assertSee('border-accent/60', false);
        $this->actingAs($mine, 'sanctum')->getJson("/api/v1/tournaments/{$t->slug}/fixtures")->assertOk()->assertJsonPath('data.stages.0.type', 'round_robin');
    }

    public function test_return_paths_only_accept_pages_on_this_site(): void
    {
        $t = $this->tournament();
        $player = $this->player(['username' => 'returner']);
        $player->forceFill(['password' => bcrypt('correct-horse-9')])->save();

        $this->get("/sign-in?return=/tournaments/{$t->slug}")->assertOk();
        $this->post('/sign-in', ['login' => 'returner', 'password' => 'correct-horse-9'])
            ->assertRedirect(url("/tournaments/{$t->slug}"));

        auth('player')->logout();
        foreach (['//evil.example/x', '/\\evil.example', 'https://evil.example/', 'javascript:alert(1)'] as $bad) {
            $this->flushSession();
            $this->get('/sign-in?return='.urlencode($bad))->assertOk()->assertSessionMissing('url.intended');
        }
    }

    public function test_tournament_pages_render_in_arabic_right_to_left(): void
    {
        $t = $this->tournament(['name' => 'Arabic Cup']);

        $this->get("/tournaments/{$t->slug}?lang=ar")->assertOk()
            ->assertSee('<html lang="ar" dir="rtl" data-theme="dark">', false)
            ->assertSee(__('Schedule', [], 'ar'))
            ->assertSee('Arabic Cup');
    }
}
