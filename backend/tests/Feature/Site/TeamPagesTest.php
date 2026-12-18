<?php

namespace Tests\Feature\Site;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Website team pages: my teams, creating a team, invitations, and the captain's manage page. */
class TeamPagesTest extends TestCase
{
    public function test_team_pages_need_a_signed_in_player(): void
    {
        $team = $this->teamWithMembers('football', 0);

        $this->get('/me/teams')->assertRedirect(route('login'));
        $this->get("/teams/{$team->slug}/manage")->assertRedirect(route('login'));
    }

    public function test_a_player_creates_a_team_and_becomes_captain(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->get('/me/teams')->assertOk()->assertSee(['Your teams', 'Create a team']);

        $response = $this->post('/me/teams', ['sport_id' => $this->sport('football')->id, 'name' => ' Night Owls FC ']);
        $team = Team::where('name', 'Night Owls FC')->firstOrFail();
        $response->assertRedirect(route('teams.manage', $team))->assertSessionHas('status');
        $this->assertSame($player->id, $team->captain_id);

        $this->get(route('teams.manage', $team))->assertOk()->assertSee(['Invite a player', 'Disband team']);
        $this->get('/me/teams')->assertSee('Night Owls FC');
    }

    public function test_a_taken_name_shows_an_error(): void
    {
        $this->teamWithMembers('football', 0)->update(['name' => 'Lions']);

        $this->actingAs($this->player(), 'player')
            ->post('/me/teams', ['sport_id' => $this->sport('football')->id, 'name' => 'LIONS'])
            ->assertSessionHasErrors('name');
    }

    public function test_only_the_captain_can_open_the_manage_page(): void
    {
        $team = $this->teamWithMembers('football', 1);
        $member = $this->memberOf($team);

        $this->actingAs($member, 'player')->get(route('teams.manage', $team))->assertForbidden();
        $this->actingAs($member, 'player')->post(route('teams.invite', $team), ['username' => 'x', 'role' => 'member'])->assertForbidden();
        $this->actingAs($team->captain, 'player')->get(route('teams.show', $team))->assertSee('Manage team');
        $this->actingAs($member, 'player')->get(route('teams.show', $team))->assertSee('Leave team')->assertDontSee('Manage team');
    }

    public function test_invite_accept_and_decline(): void
    {
        $team = $this->teamWithMembers('football', 0);
        $ana = $this->player(['username' => 'ana_k']);
        $ben = $this->player(['username' => 'ben_m']);
        $this->actingAs($team->captain, 'player');

        $this->post(route('teams.invite', $team), ['username' => '@Ana_K', 'role' => 'substitute'])
            ->assertRedirect(route('teams.manage', $team))->assertSessionHas('status');
        $this->post(route('teams.invite', $team), ['username' => 'ben_m', 'role' => 'member'])->assertSessionHasNoErrors();
        $this->post(route('teams.invite', $team), ['username' => 'nobody_here', 'role' => 'member'])->assertSessionHasErrors('username');
        $this->post(route('teams.invite', $team), ['username' => 'ana_k', 'role' => 'member'])->assertSessionHasErrors('username');
        $this->get(route('teams.manage', $team))->assertSee(['@ana_k', '@ben_m']);

        $invitation = TeamInvitation::where('invited_user_id', $ana->id)->firstOrFail();
        $this->actingAs($ana, 'player')->get('/me/teams')->assertSee(['Invitations', $team->name]);
        $this->actingAs($ana, 'player')->get('/me')->assertSee('1 invitation');
        $this->actingAs($ana, 'player')->post(route('invitations.accept', $invitation))
            ->assertRedirect(route('teams.show', $team));
        $this->assertSame(TeamRole::Substitute, $team->activeMemberships()->where('user_id', $ana->id)->first()->role);

        $other = TeamInvitation::where('invited_user_id', $ben->id)->firstOrFail();
        $this->actingAs($ana, 'player')->post(route('invitations.decline', $other))->assertSessionHasErrors('teams');
        $this->actingAs($ben, 'player')->post(route('invitations.decline', $other))->assertSessionHas('status');
        $this->assertNull($team->activeMemberships()->where('user_id', $ben->id)->first());
    }

    public function test_the_captain_revokes_changes_roles_and_removes(): void
    {
        $team = $this->teamWithMembers('football', 1);
        $member = $this->memberOf($team);
        $invitee = $this->player(['username' => 'late_one']);
        $this->actingAs($team->captain, 'player');

        $this->post(route('teams.invite', $team), ['username' => 'late_one', 'role' => 'member']);
        $invitation = TeamInvitation::where('invited_user_id', $invitee->id)->firstOrFail();
        $this->delete(route('teams.invitations.revoke', [$team, $invitation]))->assertSessionHas('status');
        $this->assertNotSame('pending', $invitation->fresh()->status->value);

        $this->put(route('teams.members.role', [$team, $member->id]), ['role' => 'substitute'])->assertSessionHas('status');
        $this->assertSame(TeamRole::Substitute, $team->activeMemberships()->where('user_id', $member->id)->first()->role);

        $this->delete(route('teams.members.remove', [$team, $team->captain_id]))->assertSessionHasErrors('team');
        $this->delete(route('teams.members.remove', [$team, $member->id]))->assertSessionHas('status');
        $this->assertNull($team->activeMemberships()->where('user_id', $member->id)->first());
    }

    public function test_renaming_and_logo(): void
    {
        Storage::fake('public');
        $team = $this->teamWithMembers('football', 0);
        $this->actingAs($team->captain, 'player');

        $this->put(route('teams.rename', $team), ['name' => 'Renamed Crew'])->assertSessionHas('status');
        $team->refresh();
        $this->assertSame('Renamed Crew', $team->name);

        $this->post(route('teams.logo', $team), ['logo' => UploadedFile::fake()->image('badge.png', 300, 300)])
            ->assertSessionHas('status');
        $this->assertNotNull($team->fresh()->logo_path);
        Storage::disk('public')->assertExists($team->fresh()->logo_path);

        $this->post(route('teams.logo', $team), ['logo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('logo');
    }

    public function test_captaincy_handover(): void
    {
        $team = $this->teamWithMembers('football', 1);
        $captain = $team->captain;
        $member = $this->memberOf($team);

        $this->actingAs($captain, 'player')->post(route('teams.transfer', $team), ['member_id' => $member->id])->assertSessionHas('status');
        $this->actingAs($captain, 'player')->get(route('teams.manage', $team))->assertSee('Cancel offer');

        $transfer = $team->captainTransfers()->latest('id')->firstOrFail();
        $this->actingAs($member, 'player')->get('/me/teams')->assertSee('Accept');
        $this->actingAs($member, 'player')->post(route('captain-transfers.respond', $transfer), ['accept' => '1'])->assertSessionHas('status');

        $this->assertSame($member->id, $team->fresh()->captain_id);
        $this->actingAs($captain, 'player')->get(route('teams.manage', $team))->assertForbidden();
    }

    public function test_leaving_and_disbanding(): void
    {
        $team = $this->teamWithMembers('football', 1);
        $member = $this->memberOf($team);

        $this->actingAs($team->captain, 'player')->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))->assertSessionHasErrors('team');

        $this->actingAs($member, 'player')->post(route('teams.leave', $team))->assertRedirect(route('me.teams'));
        $this->assertNull($team->activeMemberships()->where('user_id', $member->id)->first());

        $this->actingAs($team->captain, 'player')->post(route('teams.disband', $team))->assertRedirect(route('me.teams'));
        $this->assertSame('disbanded', $team->fresh()->status->value ?? $team->fresh()->status);
    }

    public function test_unverified_players_cannot_create_teams(): void
    {
        $this->actingAs($this->player(['email_verified_at' => null]), 'player')
            ->post('/me/teams', ['sport_id' => $this->sport('football')->id, 'name' => 'Nope'])
            ->assertRedirect();
        $this->assertNull(Team::where('name', 'Nope')->first());
    }

    private function memberOf(Team $team): User
    {
        return $team->activeMemberships()->with('user')->where('role', TeamRole::Member->value)->firstOrFail()->user;
    }
}
