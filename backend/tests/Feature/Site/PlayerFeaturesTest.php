<?php

namespace Tests\Feature\Site;

use App\Enums\MatchStatus;
use App\Enums\RegistrationStatus;
use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Exceptions\DomainRuleException;
use App\Filament\Resources\Venues\Pages\CreateVenue;
use App\Models\Follow;
use App\Models\PartnerReply;
use App\Models\PartnerRequest;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\TournamentMatch;
use App\Models\TournamentPhoto;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserNotification;
use App\Models\Venue;
use App\Services\FixtureService;
use App\Services\FollowService;
use App\Services\GalleryService;
use App\Services\InviteService;
use App\Services\MatchHistoryService;
use App\Services\PartnerService;
use App\Services\RegistrationService;
use App\Services\ReminderService;
use App\Services\ResultService;
use App\Services\TournamentService;
use App\Services\VenueService;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Player features: find a partner, follow players and teams, stats pages, venue pages,
 * tournament photo galleries and invite links.
 */
class PlayerFeaturesTest extends TestCase
{
    private function inbox(User $user, string $type): int
    {
        return UserNotification::where('user_id', $user->id)->where('type', $type)->count();
    }

    private function expectRule(string $code, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Expected domain rule [{$code}].");
        } catch (DomainRuleException $e) {
            $this->assertSame($code, $e->errorCode, $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- Find a partner

    public function test_players_find_a_partner_and_are_registered_together(): void
    {
        $t = $this->tournament(['discipline' => 'doubles', 'name' => 'Friday Pairs']);
        [$ana, $ben, $cem] = [$this->player(['display_name' => 'Ana']), $this->player(['display_name' => 'Ben']), $this->player(['display_name' => 'Cem'])];

        $this->actingAs($ana, 'player')->get("/tournaments/{$t->slug}")->assertSee('Find a partner')->assertSee('I need a partner');
        $this->post("/tournaments/{$t->slug}/partners", ['note' => 'Intermediate, free after 6pm'])
            ->assertSessionHas('status', 'Posted. Players can now offer to be your partner.');
        $post = PartnerRequest::sole();
        $this->expectRule('already_posted', fn () => app(PartnerService::class)->post($t, $ana, null));
        $this->expectRule('own_post', fn () => app(PartnerService::class)->reply($post, $ana, null));

        // Others see the post and offer.
        $this->actingAs($ben, 'player')->get("/tournaments/{$t->slug}")->assertSee('Intermediate, free after 6pm')->assertSee('Play with Ana');
        $this->post(route('partners.reply', $post), ['message' => 'I play on Fridays'])->assertSessionHas('status');
        $this->actingAs($cem, 'player')->post(route('partners.reply', $post), ['message' => 'Me too']);
        $this->assertSame(2, $this->inbox($ana, 'partner_reply'));
        // Cem has a post of his own too; it closes once he is registered elsewhere.
        $cemPost = app(PartnerService::class)->post($t, $cem, 'Anyone?');

        $this->actingAs($ana, 'player')->get("/tournaments/{$t->slug}")->assertSee('Your post')->assertSee('I play on Fridays')->assertSee('Team up');
        $benReply = PartnerReply::where('user_id', $ben->id)->sole();
        $this->post(route('partners.accept', $benReply))
            ->assertSessionHas('status', 'You have a partner. You’re both registered and your place is reserved.');

        $entry = TournamentEntry::sole();
        $this->assertSame(RegistrationStatus::Reserved, $entry->registration_status);
        $this->assertEqualsCanonicalizing([$ana->id, $ben->id], $entry->activeMembers()->pluck('user_id')->all());
        $team = Team::findOrFail($entry->team_id);
        $this->assertSame('Ana & Ben', $team->name);
        $this->assertSame($ana->id, $team->captain_id);
        $this->assertTrue($team->hasActiveMember($ben));
        $this->assertSame('matched', $post->fresh()->status);
        $this->assertSame('declined', PartnerReply::where('user_id', $cem->id)->sole()->status);
        $this->assertSame('open', $cemPost->fresh()->status);
        $this->assertSame(1, $this->inbox($ben, 'partner_matched'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'partner.matched']);

        // Ana's post is gone from the board; registered players can't post again.
        $this->actingAs($cem, 'player')->get("/tournaments/{$t->slug}")->assertDontSee('Intermediate, free after 6pm');
        $this->expectRule('already_registered', fn () => app(PartnerService::class)->post($t, $ben, null));
        $this->expectRule('already_registered', fn () => app(PartnerService::class)->reply($cemPost, $ben, null));

        // Individual tournaments have no partner board.
        $solo = $this->tournament();
        $this->get("/tournaments/{$solo->slug}")->assertDontSee('Find a partner');
        $this->expectRule('not_pairs', fn () => app(PartnerService::class)->post($solo, $cem, null));
    }

    public function test_partner_posts_respect_blocks_and_withdrawn_replies(): void
    {
        $t = $this->tournament(['discipline' => 'doubles']);
        [$ana, $ben, $cem] = [$this->player(), $this->player(), $this->player()];
        $post = app(PartnerService::class)->post($t, $ana, 'Need a partner');

        UserBlock::create(['blocker_id' => $ana->id, 'blocked_id' => $cem->id]);
        $this->actingAs($cem, 'player')->get("/tournaments/{$t->slug}")->assertDontSee('Need a partner');
        $this->expectRule('cannot_reply', fn () => app(PartnerService::class)->reply($post, $cem, null));

        $reply = app(PartnerService::class)->reply($post, $ben, null);
        app(PartnerService::class)->withdrawReply($post, $ben);
        $this->expectRule('reply_not_pending', fn () => app(PartnerService::class)->accept($reply->fresh(), $ana));
        $this->expectRule('not_yours', fn () => app(PartnerService::class)->accept($reply->fresh(), $ben));
        $this->assertSame(0, TournamentEntry::count());

        $this->actingAs($ana, 'player')->delete(route('partners.destroy', $post))->assertSessionHas('status', 'Your post was removed.');
        $this->assertSame('closed', $post->fresh()->status);
    }

    // ---------------------------------------------------------------- Follow, stats

    public function test_followers_hear_when_players_join_play_and_win(): void
    {
        $fan = $this->player();
        [$t, $match, $referee, $players] = $this->runningTournament(follow: $fan);
        [$p1, $p2] = $players;

        // The fan followed p1 before registration: told when p1 joined, never about p2.
        $this->assertSame(1, $this->inbox($fan, 'follow_joined'));

        $this->actingAs($fan, 'player')->get('/u/'.$p1->username)->assertSee('Following')->assertSee('1 follower');
        $this->get('/me/following')->assertSee($p1->username);

        // A match starting soon.
        $match->update(['scheduled_at' => now()->addMinutes(30)]);
        app(ReminderService::class)->run();
        $this->assertSame(1, $this->inbox($fan, 'follow_match'));

        // p1 wins.
        $p1Slot = $match->participants()->whereIn('tournament_entry_id', TournamentEntry::whereHas('activeMembers', fn ($q) => $q->where('user_id', $p1->id))->pluck('id'))->value('slot');
        app(ResultService::class)->submit($match, $referee, ['outcome' => 'normal', 'slot1' => $p1Slot === 1 ? 6 : 1, 'slot2' => $p1Slot === 1 ? 1 : 6, 'approve' => true]);
        $this->assertSame(1, $this->inbox($fan, 'follow_won'));
        $this->assertSame(0, $this->inbox($p1, 'follow_won'));

        // Stats from approved results.
        $stats = app(MatchHistoryService::class)->stats($p1);
        $this->assertSame(1, $stats['played']);
        $this->assertSame(100, $stats['win_rate']);
        $this->assertSame(1, $stats['current_streak']);
        $this->assertSame(5, $stats['biggest_win']['margin']);
        $this->get('/u/'.$p1->username.'/stats')->assertOk()->assertSee('Win rate')->assertSee('100%')->assertSee('Biggest win')->assertSee('6 – 1');
        $this->get('/u/'.$p2->username.'/stats')->assertOk()->assertSee('0%');

        // Players who hide their history: no stats, and followers aren't told.
        $p1->update(['privacy' => ['show_tournament_history' => false]]);
        $this->get('/u/'.$p1->username.'/stats')->assertSee('These stats are private')->assertDontSee('Biggest win');
        $other = $this->tournament();
        app(RegistrationService::class)->register($other, $p1);
        $this->assertSame(1, $this->inbox($fan, 'follow_joined'));

        // Unfollow; can't follow yourself.
        $this->delete(route('follow', ['player', $p1->username]))->assertSessionHas('status', 'Unfollowed.');
        $this->assertSame(0, Follow::count());
        $this->post(route('follow', ['player', $fan->username]))->assertSessionHasErrors('follow');
    }

    public function test_team_followers_and_blocked_players(): void
    {
        $team = $this->teamWithMembers('padel', 1);
        $fan = $this->player();
        $blocked = $this->player();
        $this->actingAs($fan, 'player')->get('/teams/'.$team->slug)->assertSee('Follow')->assertSee('0 followers');
        $this->post(route('follow', ['team', $team->slug]))->assertSessionHas('status');
        app(FollowService::class)->follow($blocked, $team->captain);
        UserBlock::create(['blocker_id' => $team->captain_id, 'blocked_id' => $blocked->id]);

        $t = $this->tournament(['discipline' => 'doubles', 'name' => 'Pairs Night']);
        app(RegistrationService::class)->register($t, $team->captain, $team, $team->activeMemberships()->pluck('user_id')->all());

        $n = UserNotification::where('user_id', $fan->id)->where('type', 'follow_joined')->sole();
        $this->assertSame($team->name.' joined a tournament', $n->title);
        $this->assertSame(0, $this->inbox($blocked, 'follow_joined'));
    }

    // ---------------------------------------------------------------- Venues

    public function test_venues_have_pages_with_photos_hours_and_upcoming_tournaments(): void
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $admin->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Livewire::test(CreateVenue::class)
            ->fillForm(['name' => 'Duhok Padel Club', 'city' => 'Duhok', 'address' => 'Zakho Road 12', 'opening_hours' => 'Sat–Thu 16:00–24:00', 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $venue = Venue::sole();
        $this->assertSame('duhok-padel-club', $venue->slug);

        $t = $this->tournament(['name' => 'Club Night', 'venue_id' => $venue->id, 'venue_name' => $venue->name, 'city' => 'Duhok']);
        $this->get('/venues')->assertOk()->assertSee('Duhok Padel Club')->assertSee('1 upcoming tournament');
        $this->get('/venues/duhok-padel-club')->assertOk()->assertSee('Club Night')->assertSee('Sat–Thu 16:00–24:00')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Duhok%20Padel%20Club%2C%20Zakho%20Road%2012%2C%20Duhok', false);
        $this->get("/tournaments/{$t->slug}")->assertSee(route('venues.show', $venue), false);
        $this->assertSame('duhok-padel-club', $this->getJson("/api/v1/tournaments/{$t->slug}")->json('data.venue.slug'));

        $venue->update(['is_active' => false]);
        $this->get('/venues/duhok-padel-club')->assertNotFound();
        $this->get("/tournaments/{$t->slug}")->assertDontSee(route('venues.show', $venue), false);
        $this->assertFalse($admin->can('delete', $venue));

        // Organizers without tournaments.create don't manage venues.
        $this->assertFalse($this->staff(RoleName::Referee)->can('viewAny', Venue::class));
    }

    // ---------------------------------------------------------------- Gallery

    public function test_staff_add_photos_and_everyone_can_open_and_share_them(): void
    {
        Storage::fake('public');
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $t = $this->tournament(['name' => 'Photo Cup'], organizer: $organizer);
        foreach (['a', 'b', 'c'] as $n) {
            Storage::disk('public')->put("tournament-photos/{$n}.jpg", 'x');
        }

        $this->expectRule('not_allowed', fn () => app(GalleryService::class)->add($t, $this->player(), ['tournament-photos/a.jpg']));
        $this->assertSame(3, app(GalleryService::class)->add($t, $organizer, ['tournament-photos/a.jpg', 'tournament-photos/b.jpg', 'tournament-photos/c.jpg'], 'Final day'));
        [$first, $second, $third] = TournamentPhoto::orderBy('sort')->get()->all();

        $this->get("/tournaments/{$t->slug}")->assertSee('Photos')->assertSee('See all 3 photos')->assertSee(route('tournaments.photo', [$t->slug, $first->id]), false);
        $this->get("/tournaments/{$t->slug}/photos")->assertOk()->assertSee($second->url(), false);
        $this->get("/tournaments/{$t->slug}/photos/{$second->id}")->assertOk()->assertSee('2 / 3')
            ->assertSee(route('tournaments.photo', [$t->slug, $first->id]), false)
            ->assertSee(route('tournaments.photo', [$t->slug, $third->id]), false)
            ->assertSee('og:image', false);
        $this->get("/tournaments/{$t->slug}/photos/999")->assertNotFound();

        app(GalleryService::class)->remove($third, $organizer);
        Storage::disk('public')->assertMissing('tournament-photos/c.jpg');
        $this->assertCount(2, $this->getJson("/api/v1/tournaments/{$t->slug}")->json('data.photos'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'gallery.photos_added']);
    }

    // ---------------------------------------------------------------- Invites

    public function test_friends_who_sign_up_with_an_invite_link_are_credited_once(): void
    {
        $host = $this->player(['display_name' => 'Rand']);
        $this->actingAs($host, 'player')->get('/me/invite')->assertOk()->assertSee('Your invite link');
        $code = $host->fresh()->invite_code;
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $code);
        $this->assertSame($code, app(InviteService::class)->codeFor($host->fresh()));
        auth('player')->logout();

        $this->get('/join/NOTACODE')->assertRedirect(route('home'));
        $this->get('/join/'.$code)->assertRedirect(route('register'));
        $this->get('/sign-up')->assertSee('Rand invited you to RIVALO.');
        $this->post('/sign-up', [
            'username' => 'new_friend', 'email' => 'friend@example.test',
            'password' => 'long-password-123', 'password_confirmation' => 'long-password-123',
        ])->assertRedirect();

        $friend = User::where('username', 'new_friend')->sole();
        $this->assertSame($host->id, $friend->invited_by_id);
        $this->assertSame(1, $this->inbox($host, 'friend_joined'));
        $this->assertNull(app(InviteService::class)->credit($friend, $code)); // only once
        $this->assertNull(app(InviteService::class)->credit($host, $code));   // never yourself

        $this->get('/me/invite')->assertOk(); // the new friend's own page
        $this->flushSession();
        $this->actingAs($host, 'player')->get('/me/invite')->assertSee('Friends who joined')->assertSee('new_friend');
    }

    /** @return array{0: Tournament, 1: TournamentMatch, 2: User, 3: list<User>} */
    private function runningTournament(?User $follow = null): array
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $referee = $this->staff(RoleName::Referee);
        $t = $this->tournament(['name' => 'Follow Cup', 'max_entrants' => 8], organizer: $organizer);
        app(TournamentService::class)->assignStaff($t, $referee, $admin, StaffRole::Referee);
        $people = [$this->player(), $this->player()];
        if ($follow) {
            $this->actingAs($follow, 'player')->post(route('follow', ['player', $people[0]->username]))->assertSessionHas('status');
        }
        foreach ($people as $p) {
            app(VenueService::class)->checkIn(app(RegistrationService::class)->register($t->fresh(), $p), $organizer);
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $admin, TournamentStatus::RegistrationClosed);
        app(FixtureService::class)->generate($t, $organizer);
        app(FixtureService::class)->publish($t, $organizer);
        $match = TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->firstOrFail();

        return [$t->fresh(), $match, $referee, $people];
    }
}
