<?php

namespace Tests\Feature\Site;

use App\Enums\RoleName;
use App\Models\UserNotification;
use App\Services\Notifier;
use App\Services\RegistrationService;
use App\Services\VenueService;
use App\Support\CheckInCode;
use Tests\TestCase;

/** Website inbox, "My tournaments" and the check-in ticket. */
class InboxAndTicketsTest extends TestCase
{
    public function test_pages_need_a_signed_in_player(): void
    {
        $this->get('/me/inbox')->assertRedirect(route('login'));
        $this->get('/me/tournaments')->assertRedirect(route('login'));
        $this->get('/me/tournaments/1')->assertRedirect(route('login'));
    }

    public function test_the_inbox_lists_only_my_messages_and_opens_their_links(): void
    {
        $me = $this->player();
        $other = $this->player();
        $tournament = $this->tournament();
        app(Notifier::class)->deliver([$me->id], 'waitlist_promoted', ['tournament' => $tournament->name], ['tournament', $tournament->slug], null);
        app(Notifier::class)->deliver([$me->id], 'report_reviewed', ['outcome' => 'feedback'], null, null);
        app(Notifier::class)->deliver([$other->id], 'report_reviewed', ['outcome' => 'feedback'], null, null);
        [$plain, $linked] = UserNotification::where('user_id', $me->id)->orderByDesc('id')->get()->all();
        $theirs = UserNotification::where('user_id', $other->id)->firstOrFail();

        $this->actingAs($me, 'player');
        $this->get('/')->assertSee('Inbox, 2 unread');
        $this->get('/me/inbox')->assertOk()->assertSee([$linked->title, $plain->title, '2 unread', 'Mark all as read']);

        $this->post(route('inbox.open', $linked->id))->assertRedirect(route('tournaments.show', $tournament->slug));
        $this->assertNotNull($linked->fresh()->read_at);
        $this->post(route('inbox.open', $plain->id))->assertRedirect(route('inbox').'#n-'.$plain->id);
        $this->post(route('inbox.open', $theirs->id))->assertNotFound();
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_mark_all_as_read(): void
    {
        $me = $this->player();
        app(Notifier::class)->deliver([$me->id], 'report_reviewed', ['outcome' => 'feedback'], null, 'a');
        app(Notifier::class)->deliver([$me->id], 'report_reviewed', ['outcome' => 'feedback'], null, 'b');

        $this->actingAs($me, 'player')->post(route('inbox.read-all'))->assertRedirect(route('inbox'))->assertSessionHas('status');
        $this->assertSame(0, UserNotification::where('user_id', $me->id)->whereNull('read_at')->count());
        $this->get('/me/inbox')->assertDontSee('Mark all as read');
    }

    public function test_my_tournaments_and_the_check_in_ticket(): void
    {
        $tournament = $this->tournament(['venue_name' => 'Padel Hall']);
        $player = $this->player();
        $entry = app(RegistrationService::class)->register($tournament, $player);
        $member = $entry->activeMembers()->firstOrFail();
        $code = CheckInCode::for($member);

        $this->actingAs($player, 'player');
        $this->get('/me/tournaments')->assertOk()->assertSee([$tournament->name, 'Coming up', 'Check-in code']);
        $this->get(route('tournaments.show', $tournament->slug))->assertSee('Show check-in code');

        $this->get(route('me.ticket', $entry->id))
            ->assertOk()
            ->assertSee([$tournament->name, 'Padel Hall', $code])
            ->assertSee('<svg', false);
        $this->assertSame($player->id, CheckInCode::resolve($code)->user_id);

        // Someone else cannot see this ticket.
        $this->actingAs($this->player(), 'player')->get(route('me.ticket', $entry->id))->assertNotFound();
    }

    public function test_the_ticket_says_when_the_player_is_checked_in(): void
    {
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $tournament = $this->tournament(organizer: $organizer);
        $player = $this->player();
        $entry = app(RegistrationService::class)->register($tournament, $player);
        app(VenueService::class)->checkIn($entry, $organizer);

        $this->actingAs($player, 'player')->get(route('me.ticket', $entry->id))
            ->assertOk()->assertSee('You are checked in')->assertDontSee(CheckInCode::for($entry->activeMembers()->first()));
    }

    public function test_cancelled_registrations_move_to_past_and_have_no_code(): void
    {
        $tournament = $this->tournament();
        $player = $this->player();
        $entry = app(RegistrationService::class)->register($tournament, $player);
        app(RegistrationService::class)->cancel($entry, $player);

        $this->actingAs($player, 'player');
        $this->get('/me/tournaments')->assertSee(['Past and cancelled', 'No tournaments coming up']);
        // The cancelled entry has no active roster, so the ticket is gone.
        $this->get(route('me.ticket', $entry->id))->assertNotFound();
    }
}
