<?php

namespace Tests\Feature\Site;

use App\Enums\UserStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Website account settings: profile, photo, privacy, notifications, password, deletion. */
class SettingsPageTest extends TestCase
{
    public function test_settings_need_a_signed_in_player(): void
    {
        $this->get('/me/settings')->assertRedirect(route('login'));
        $this->put('/me/profile', ['display_name' => 'X'])->assertRedirect(route('login'));
    }

    public function test_the_page_shows_every_section(): void
    {
        $this->actingAs($this->player(['display_name' => 'Rand']), 'player')
            ->get('/me/settings')
            ->assertOk()
            ->assertSee('Rand')
            ->assertSee(['Privacy', 'Notifications', 'Change password', 'Delete account'])
            ->assertSee('name="on[]" value="show_teams"', false);
    }

    public function test_a_player_edits_their_profile(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->put('/me/profile', ['display_name' => '  Ana  ', 'city' => 'Erbil', 'phone' => '+964 750 111 2233'])
            ->assertRedirect(route('me.settings').'#profile')->assertSessionHas('status');
        $player->refresh();
        $this->assertSame(['Ana', 'Erbil', '+964 750 111 2233'], [$player->display_name, $player->city, $player->phone]);

        $this->put('/me/profile', ['phone' => 'call me'])->assertSessionHasErrors('phone');
        $this->put('/me/profile', ['display_name' => str_repeat('a', 61)])->assertSessionHasErrors('display_name');
    }

    public function test_switches_left_unchecked_are_saved_as_off(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->put('/me/privacy', ['on' => ['show_city', 'not_a_setting']])->assertSessionHas('status');
        $this->assertSame(
            ['show_display_name' => false, 'show_city' => true, 'show_teams' => false, 'show_tournament_history' => false],
            $player->fresh()->resolvedPrivacy(),
        );

        $this->put('/me/notifications', ['on' => ['news']])->assertSessionHas('status');
        $prefs = $player->fresh()->resolvedNotificationPreferences();
        $this->assertTrue($prefs['news']);
        $this->assertFalse($prefs['team_invitations']);
        $this->assertArrayNotHasKey('not_a_setting', $player->fresh()->privacy);
    }

    public function test_a_player_adds_and_removes_a_photo(): void
    {
        Storage::fake('public');
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->post('/me/photo', ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertSessionHas('status');
        $path = $player->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->post('/me/photo', ['avatar' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertSessionHasErrors('avatar');

        $this->delete('/me/photo')->assertSessionHas('status');
        $this->assertNull($player->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_changing_the_password_needs_the_current_one_and_keeps_this_browser_signed_in(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->put('/me/password', ['current_password' => 'wrong', 'password' => 'NewPassword-2026', 'password_confirmation' => 'NewPassword-2026'])
            ->assertSessionHasErrors('current_password');

        $this->put('/me/password', ['current_password' => 'password-123', 'password' => 'NewPassword-2026', 'password_confirmation' => 'NewPassword-2026'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertTrue(Hash::check('NewPassword-2026', $player->fresh()->password));

        $this->get('/me/settings')->assertOk();
        $this->assertAuthenticatedAs($player->fresh(), 'player');
    }

    public function test_a_player_schedules_and_cancels_account_deletion(): void
    {
        $player = $this->player();
        $this->actingAs($player, 'player');

        $this->post('/me/delete', ['delete_password' => 'wrong'])->assertSessionHasErrors('delete_password');
        $this->assertSame(UserStatus::Active, $player->fresh()->status);

        $this->post('/me/delete', ['delete_password' => 'password-123', 'reason' => 'Moving away'])->assertSessionHas('status');
        $this->assertSame(UserStatus::PendingDeletion, $player->fresh()->status);
        $this->get('/me/settings')->assertOk()->assertSee('Keep my account');
        $this->get('/me')->assertOk()->assertSee('Your account is scheduled for deletion.');

        $this->post('/me/delete', ['delete_password' => 'password-123'])->assertSessionHasErrors('deletion');

        $this->post('/me/delete/cancel')->assertSessionHas('status');
        $this->assertSame(UserStatus::Active, $player->fresh()->status);
    }

    public function test_a_captain_of_a_shared_team_must_hand_over_first(): void
    {
        $team = $this->teamWithMembers('padel', 1);
        $this->actingAs($team->captain, 'player');

        $this->post('/me/delete', ['delete_password' => 'password-123'])->assertSessionHasErrors('deletion');
        $this->assertSame(UserStatus::Active, $team->captain->fresh()->status);
    }
}
