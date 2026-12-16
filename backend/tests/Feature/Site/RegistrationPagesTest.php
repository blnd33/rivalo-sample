<?php

namespace Tests\Feature\Site;

use App\Enums\RegistrationStatus;
use App\Enums\RoleName;
use App\Enums\TournamentStatus;
use App\Models\TournamentEntry;
use App\Services\RegistrationService;
use App\Services\TournamentService;
use Tests\TestCase;

/**
 * Tournament registration on the website: the same rules as the app (RegistrationService), shown
 * as messages on the page instead of JSON errors.
 */
class RegistrationPagesTest extends TestCase
{
    public function test_guests_are_sent_to_sign_in_and_come_back(): void
    {
        $t = $this->tournament();

        $this->get("/tournaments/{$t->slug}/register")->assertRedirect(route('login'));
        $this->post("/tournaments/{$t->slug}/register")->assertRedirect(route('login'));
        $this->assertSame(0, TournamentEntry::count());
    }

    public function test_a_player_registers_individually_and_gets_a_reserved_place(): void
    {
        $player = $this->player();
        $t = $this->tournament(['name' => 'Solo Cup']);

        $this->actingAs($player, 'player')->get("/tournaments/{$t->slug}")->assertSee(route('tournaments.register', $t->slug), false);
        $this->get("/tournaments/{$t->slug}/register")->assertOk()->assertSee('Confirm registration');

        $this->post("/tournaments/{$t->slug}/register")
            ->assertRedirect(route('tournaments.show', $t->slug))
            ->assertSessionHas('status', "You're in. Your place is reserved.");

        $entry = TournamentEntry::sole();
        $this->assertSame(RegistrationStatus::Reserved, $entry->registration_status);
        $this->assertSame($player->id, $entry->registered_by_id);

        // Registered players go straight to the tournament page instead of a second form.
        $this->get("/tournaments/{$t->slug}/register")->assertRedirect(route('tournaments.show', $t->slug));
        $this->get("/tournaments/{$t->slug}")->assertSee('Your registration')->assertSee('Cancel registration');
    }

    public function test_a_full_tournament_puts_new_players_on_the_waitlist(): void
    {
        $t = $this->tournament(['max_entrants' => 2, 'min_entrants' => 2]);
        app(RegistrationService::class)->register($t, $this->player());
        app(RegistrationService::class)->register($t, $this->player());

        $this->actingAs($this->player(), 'player')->get("/tournaments/{$t->slug}")->assertSee('Join waitlist');
        $this->post("/tournaments/{$t->slug}/register")->assertSessionHas('status', "The tournament is full. You're on the waitlist.");
        $this->assertSame(1, TournamentEntry::where('registration_status', RegistrationStatus::Waitlisted->value)->count());
    }

    public function test_rule_refusals_are_shown_on_the_page(): void
    {
        $t = $this->tournament();

        // Unverified email: the service refuses and the message comes back to the form.
        $unverified = $this->player(['email_verified_at' => null]);
        $this->actingAs($unverified, 'player')
            ->from("/tournaments/{$t->slug}/register")
            ->post("/tournaments/{$t->slug}/register")
            ->assertRedirect("/tournaments/{$t->slug}/register")
            ->assertSessionHasErrors(['registration' => 'Verify your email address before registering.']);

        // Registration not open yet: the form is not offered.
        $published = $this->tournament([], TournamentStatus::Published);
        $this->actingAs($this->player(), 'player')->get("/tournaments/{$published->slug}/register")
            ->assertRedirect(route('tournaments.show', $published->slug))
            ->assertSessionHasErrors('registration');

        // Paid entry stays blocked while the compliance flag is off (D7).
        $this->enablePaidEntry();
        $paid = $this->tournament(['entry_fee_minor' => 25000, 'funding_model' => 'player_funded', 'prize_rules' => 'Published prize rules.', 'name' => 'Paid Cup']);
        $this->enablePaidEntry(false);
        $this->post("/tournaments/{$paid->slug}/register")->assertSessionHasErrors('registration');

        $this->assertSame(0, TournamentEntry::count());
    }

    public function test_captains_register_a_pair_with_its_members(): void
    {
        $team = $this->teamWithMembers('padel', 1);
        $partner = $team->activeMemberships()->where('user_id', '!=', $team->captain_id)->first()->user;
        $t = $this->tournament(['discipline' => 'doubles', 'name' => 'Pair Open']);

        $this->actingAs($team->captain, 'player')->get("/tournaments/{$t->slug}/register")
            ->assertOk()
            ->assertSee($team->name)
            ->assertSee('@'.$partner->username);

        // Too few players: the roster rule is explained, nothing is saved.
        $this->post("/tournaments/{$t->slug}/register", ['team' => $team->slug, 'roster' => [$team->captain_id => 'player', $partner->id => 'none']])
            ->assertSessionHasErrors(['registration' => 'Choose between 2 and 2 players.']);
        $this->assertSame(0, TournamentEntry::count());

        $this->post("/tournaments/{$t->slug}/register", ['team' => $team->slug, 'roster' => [$team->captain_id => 'player', $partner->id => 'player']])
            ->assertSessionHas('status', "You're in. Your place is reserved.");

        $entry = TournamentEntry::sole();
        $this->assertSame($team->id, $entry->team_id);
        $this->assertEqualsCanonicalizing([$team->captain_id, $partner->id], $entry->activeMembers()->pluck('user_id')->all());

        // The partner sees the registration but may not cancel it (only the captain can).
        $this->actingAs($partner, 'player')->get("/tournaments/{$t->slug}")->assertSee('Your registration')->assertDontSee('Cancel registration');
        $this->post(route('entries.cancel', $entry))->assertForbidden();
    }

    public function test_only_captains_can_register_their_team(): void
    {
        $team = $this->teamWithMembers('padel', 1);
        $partner = $team->activeMemberships()->where('user_id', '!=', $team->captain_id)->first()->user;
        $t = $this->tournament(['discipline' => 'doubles']);

        // A member who is not the captain has no eligible team on the form…
        $this->actingAs($partner, 'player')->get("/tournaments/{$t->slug}/register")->assertOk()->assertSee('No eligible team');

        // …and posting the team anyway is refused by the service.
        $this->post("/tournaments/{$t->slug}/register", ['team' => $team->slug, 'roster' => [$team->captain_id => 'player', $partner->id => 'player']])
            ->assertSessionHasErrors(['registration' => 'Only the team captain can register the team.']);
        $this->assertSame(0, TournamentEntry::count());
    }

    public function test_players_cancel_their_registration_and_the_waitlist_moves_up(): void
    {
        $t = $this->tournament(['max_entrants' => 2, 'min_entrants' => 2]);
        $player = $this->player();
        $mine = app(RegistrationService::class)->register($t, $player);
        app(RegistrationService::class)->register($t, $this->player());
        $waiting = app(RegistrationService::class)->register($t, $this->player());

        // Someone else cannot cancel it.
        $this->actingAs($this->player(), 'player')->post(route('entries.cancel', $mine))->assertForbidden();

        $this->actingAs($player, 'player')->post(route('entries.cancel', $mine), ['reason' => 'Injured'])
            ->assertRedirect(route('tournaments.show', $t->slug))
            ->assertSessionHas('status', 'Registration cancelled.');

        $this->assertSame(RegistrationStatus::Cancelled, $mine->fresh()->registration_status);
        $this->assertSame(RegistrationStatus::Reserved, $waiting->fresh()->registration_status);
    }

    public function test_cancelling_after_registration_closes_is_refused_with_a_message(): void
    {
        $t = $this->tournament();
        $player = $this->player();
        $entry = app(RegistrationService::class)->register($t, $player);
        $t = app(TournamentService::class)->transition($t, $this->staff(RoleName::SuperAdmin), TournamentStatus::RegistrationClosed);

        $this->actingAs($player, 'player')->get("/tournaments/{$t->slug}")
            ->assertDontSee('Yes, cancel my registration')
            ->assertSee('Registration has closed. Contact the organizer to withdraw.');

        $this->post(route('entries.cancel', $entry))
            ->assertSessionHasErrors(['registration' => 'Registration has closed. Contact the organizer to withdraw.']);
        $this->assertSame(RegistrationStatus::Reserved, $entry->fresh()->registration_status);
    }
}
