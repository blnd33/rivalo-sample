<?php

namespace Tests\Feature\Site;

use App\Enums\MatchStatus;
use App\Enums\ResultStatus;
use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Filament\Resources\Tournaments\Pages\EditTournament;
use App\Models\Announcement;
use App\Models\MatchResult;
use App\Models\MvpVote;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Services\FixtureService;
use App\Services\MvpService;
use App\Services\PointsService;
use App\Services\RegistrationService;
use App\Services\ResultService;
use App\Services\TournamentService;
use App\Services\VenueService;
use App\Support\Exports;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Event-day tools: courtside scoring for referees, announcements to a tournament's players,
 * sponsors on the venue screen, and the player of the tournament vote.
 */
class EventDayTest extends TestCase
{
    public function test_a_referee_scores_and_approves_a_match_from_the_phone_page(): void
    {
        [$t, $match, $referee, $organizer, $players] = $this->runningTournament();

        // Players and unassigned staff cannot use the page.
        $this->actingAs($players[0], 'player')->get('/referee/matches/'.$match->id)->assertForbidden();
        $this->actingAs($players[0], 'player')->get('/me')->assertDontSee('Courtside scoring');

        $this->actingAs($referee, 'player')->get('/me')->assertSee('Courtside scoring');
        $this->get('/referee')->assertOk()->assertSee($t->name)->assertSee('Ready to play')
            ->assertSee(route('referee.match', $match), false);
        $this->get('/referee/matches/'.$match->id)->assertOk()->assertSee('Save and approve');

        $this->post('/referee/matches/'.$match->id, ['outcome' => 'normal', 'slot1' => 3, 'slot2' => 1])
            ->assertRedirect(route('referee', ['tournament' => $t->slug]))
            ->assertSessionHas('status', 'Result approved. It is live on the website and the venue screen.');
        $match->refresh();
        $this->assertSame(MatchStatus::Completed, $match->status);
        $this->assertSame(['slot1' => 3, 'slot2' => 1], $match->approvedResult->scores);
        $this->get('/referee')->assertSee('Latest results')->assertSee('3 – 1');

        // A second save is refused with the service's message.
        $this->post('/referee/matches/'.$match->id, ['outcome' => 'normal', 'slot1' => 4, 'slot2' => 1])
            ->assertSessionHasErrors(['score' => 'This match already has an approved result. Raise a dispute if it is wrong.']);
    }

    public function test_a_referee_approves_or_rejects_what_players_sent(): void
    {
        [$t, $match, $referee, $organizer, $players] = $this->runningTournament();
        $player = User::find($match->participants()->where('slot', 1)->first()->entry->activeMembers()->first()->user_id);
        app(ResultService::class)->submit($match, $player, ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0]);
        $pending = MatchResult::where('match_id', $match->id)->where('status', ResultStatus::Submitted->value)->sole();

        $this->actingAs($referee, 'player')->get('/referee')->assertSee('Waiting for your approval')->assertSee('2 – 0');
        $this->get('/referee/matches/'.$match->id)->assertSee('Sent by a player')->assertSee('Approve');

        $this->post(route('referee.reject', $pending), ['note' => ''])->assertSessionHasErrors('note');
        $this->post(route('referee.reject', $pending), ['note' => 'Score sheet says 2-1'])->assertRedirect(route('referee.match', $match));
        $this->assertSame(ResultStatus::Rejected, $pending->fresh()->status);

        app(ResultService::class)->submit($match->fresh(), $player, ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 1]);
        $again = MatchResult::where('match_id', $match->id)->where('status', ResultStatus::Submitted->value)->sole();
        // An organizer who is not the referee may enter scores but not approve them.
        $this->actingAs($organizer, 'player')->post(route('referee.approve', $again))->assertSessionHasErrors('score');
        $this->actingAs($referee, 'player')->post(route('referee.approve', $again))->assertSessionHas('status');
        $this->assertSame(MatchStatus::Completed, $match->fresh()->status);
    }

    public function test_staff_message_every_player_and_the_update_shows_on_the_page_and_screen(): void
    {
        [$t, $match, $referee, $organizer, $players] = $this->runningTournament();
        $stranger = $this->player();

        // Players cannot message; the referee can, from the phone page.
        $this->actingAs($players[0], 'player')->post(route('referee.message', $t), ['body' => 'Hello'])->assertSessionHasErrors(['message' => 'Only this tournament’s organizers and referees can message its players.']);
        $this->actingAs($referee, 'player')->get('/referee')->assertSee('Message all players');
        $this->post(route('referee.message', $t), ['body' => 'Court 3 is delayed 20 minutes.', 'show_on_event' => '1'])
            ->assertSessionHas('status', 'Message sent to the players.');
        // A double tap sends once.
        $this->post(route('referee.message', $t), ['body' => 'Court 3 is delayed 20 minutes.', 'show_on_event' => '1']);
        $this->assertSame(1, Announcement::count());

        foreach ($players as $p) {
            $this->assertSame(1, $p->inbox()->where('type', 'announcement')->count());
        }
        $this->assertSame(0, $stranger->inbox()->count());

        $this->get('/tournaments/'.$t->slug)->assertSee('Updates from the venue')->assertSee('Court 3 is delayed 20 minutes.');
        $this->get('/tournaments/'.$t->slug.'/fixtures')->assertSee('Court 3 is delayed 20 minutes.');
        $this->get('/tournaments/'.$t->slug.'/tv')->assertSee('Court 3 is delayed 20 minutes.');
        $this->getJson('/api/v1/tournaments/'.$t->slug)->assertJsonPath('data.updates.0.body', 'Court 3 is delayed 20 minutes.');

        // A message kept off the page reaches inboxes only; old updates drop off after two days.
        app(AnnouncementService::class)->sendToTournament($t, $organizer, 'Bring your ID card.', showOnEvent: false);
        $this->get('/tournaments/'.$t->slug)->assertDontSee('Bring your ID card.');
        $this->travel(3)->days();
        $this->get('/tournaments/'.$t->slug)->assertDontSee('Updates from the venue');
    }

    public function test_public_sponsors_show_on_the_tournament_pages_and_rotate_on_the_venue_screen(): void
    {
        [$t] = $this->runningTournament();
        $admin = $this->staff(RoleName::SuperAdmin);
        foreach (['Shown Co', 'Hidden Co'] as $name) {
            $sponsor = Sponsor::create(['name' => $name, 'is_public' => $name === 'Shown Co', 'contact_email' => 'private-sponsor@example.test']);
            SponsorContribution::create(['sponsor_id' => $sponsor->id, 'tournament_id' => $t->id, 'type' => 'cash', 'restriction' => 'unrestricted', 'committed_minor' => 100000, 'currency' => 'IQD', 'created_by_id' => $admin->id]);
        }

        foreach (['', '/fixtures', '/tv'] as $page) {
            $this->get('/tournaments/'.$t->slug.$page)->assertOk()
                ->assertSee('Supported by')->assertSee('Shown Co')
                ->assertDontSee('Hidden Co')->assertDontSee('private-sponsor@example.test')->assertDontSee('100,000');
        }
        $this->get('/tournaments/'.$t->slug.'/tv')->assertSee('data-tv-sponsors', false);
    }

    public function test_players_vote_for_the_player_of_the_tournament(): void
    {
        [$t, $match, $referee, $organizer, $players] = $this->runningTournament(4);
        $outsider = $this->player();
        // Play the bracket out and confirm the final placements.
        while ($next = TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->first()) {
            app(ResultService::class)->submit($next, $referee, ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0, 'approve' => true]);
        }
        app(PointsService::class)->finalize($t->fresh(), $organizer);
        $t = $t->fresh();
        [$a, $b, $c, $d] = $players;

        // Voting opened: everyone who played got an invitation.
        $this->assertSame(1, $a->inbox()->where('type', 'mvp_vote_open')->count());
        $this->get('/tournaments/'.$t->slug)->assertSee('Player of the tournament')->assertSee('Only players of this tournament can vote.');
        $this->actingAs($a, 'player')->get('/tournaments/'.$t->slug)->assertSee('Who was the best player?')->assertSee($b->publicName());

        // Rules: no self votes, no outsiders, candidates from this tournament only.
        $this->post(route('tournaments.mvp', $t->slug), ['candidate' => $a->id])->assertSessionHasErrors(['mvp' => 'Vote for another player.']);
        $this->post(route('tournaments.mvp', $t->slug), ['candidate' => $outsider->id])->assertSessionHasErrors(['mvp' => 'Choose a player from this tournament.']);
        $this->actingAs($outsider, 'player')->post(route('tournaments.mvp', $t->slug), ['candidate' => $a->id])->assertSessionHasErrors(['mvp' => 'Only players of this tournament can vote.']);

        // B gets two votes; A changes their vote from C to B. C gets one.
        $this->actingAs($a, 'player')->post(route('tournaments.mvp', $t->slug), ['candidate' => $c->id])->assertSessionHas('status');
        $this->post(route('tournaments.mvp', $t->slug), ['candidate' => $b->id]);
        $this->actingAs($c, 'player')->post(route('tournaments.mvp', $t->slug), ['candidate' => $b->id]);
        $this->actingAs($b, 'player')->post(route('tournaments.mvp', $t->slug), ['candidate' => $c->id]);
        $this->assertSame(3, MvpVote::count());
        // Nothing is decided while voting is open; counts stay secret.
        $this->assertNull(app(MvpService::class)->decide($t));
        $this->get('/tournaments/'.$t->slug)->assertDontSee('2 votes');

        $this->travel(MvpService::VOTE_HOURS + 1)->hours();
        $this->assertSame(1, app(MvpService::class)->decideDue());
        $t->refresh();
        $this->assertSame([$b->id, 2], [$t->mvp_user_id, $t->mvp_votes]);
        $this->actingAs($d, 'player')->post(route('tournaments.mvp', $t->slug), ['candidate' => $a->id])
            ->assertSessionHasErrors(['mvp' => 'Voting for the player of the tournament is closed.']);

        $this->assertSame(1, $b->inbox()->where('type', 'mvp_won')->count());
        $this->assertSame(1, $d->inbox()->where('type', 'mvp_announced')->count());
        $this->get('/tournaments/'.$t->slug)->assertSee('Player of the tournament')->assertSee($b->publicName())->assertSee('2 votes');
        $this->get('/u/'.$b->username)->assertSee('Player of the tournament')->assertSee($t->name);
        $this->getJson('/api/v1/users/'.$b->username)->assertJsonPath('data.player_of_the_tournament.0.votes', 2)
            ->assertJsonPath('data.badges', fn ($badges) => collect($badges)->contains('key', MvpService::BADGE_KEY));
    }

    public function test_a_tied_vote_goes_to_the_higher_finisher_and_no_votes_means_no_award(): void
    {
        [$t, $match, $referee, $organizer, [$a, $b]] = $this->runningTournament();
        app(ResultService::class)->submit($match, $referee, ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0, 'approve' => true]);
        app(PointsService::class)->finalize($t->fresh(), $organizer);
        $champion = User::find($match->fresh()->winnerEntry->activeMembers()->first()->user_id);
        app(MvpService::class)->vote($t->fresh(), $a, $b->id);
        app(MvpService::class)->vote($t->fresh(), $b, $a->id);

        $this->travel(MvpService::VOTE_HOURS + 1)->hours();
        $this->assertSame($champion->id, app(MvpService::class)->decide($t->fresh())->id);

        // Another finished tournament with no votes: no award, and deciding again changes nothing.
        [$t2, $m2, $ref2, $org2] = $this->runningTournament();
        app(ResultService::class)->submit($m2, $ref2, ['outcome' => 'normal', 'slot1' => 1, 'slot2' => 0, 'approve' => true]);
        app(PointsService::class)->finalize($t2->fresh(), $org2);
        $this->travel(MvpService::VOTE_HOURS + 1)->hours();
        $this->assertNull(app(MvpService::class)->decide($t2->fresh()));
        $this->assertNotNull($t2->fresh()->mvp_decided_at);
        $this->assertNull(app(MvpService::class)->decide($t2->fresh()));
    }

    public function test_organizers_export_registrations_and_results_to_excel(): void
    {
        [$t, $match, $referee, $organizer, $players] = $this->runningTournament();
        app(ResultService::class)->submit($match, $referee, ['outcome' => 'normal', 'slot1' => 4, 'slot2' => 2, 'approve' => true]);
        $organizer->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($organizer);

        $page = Livewire::test(EditTournament::class, ['record' => $t->slug]);
        $registrations = $this->sheet($page->callAction('exportRegistrations'));
        $this->assertSame(['Entrant', 'Team', 'Players (username)'], array_slice($registrations[0], 0, 3));
        $this->assertCount(3, $registrations);
        $this->assertContains('@'.$players[0]->username, array_column($registrations, 2));
        $this->assertNotContains($players[0]->email, array_merge(...$registrations));

        $results = $this->sheet(Livewire::test(EditTournament::class, ['record' => $t->slug])->callAction('exportResults'));
        $this->assertSame('Stage', $results[0][0]);
        $row = collect($results)->first(fn ($r) => ($r[9] ?? null) === 4);
        $this->assertNotNull($row, 'The approved 4–2 result is in the sheet.');
        $this->assertSame(2, $row[10]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export.registrations']);

        // A referee of another tournament cannot export this one.
        $other = $this->staff(RoleName::Referee);
        $this->expectException(HttpException::class);
        Exports::registrations($t, $other);
    }

    private function sheet($livewire): array
    {
        $download = $livewire->effects['download'] ?? null;
        $this->assertNotNull($download, 'The action should download a file.');
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, base64_decode($download['content']));
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $r) {
                $rows[] = $r->toArray();
            }
            break;
        }
        $reader->close();
        unlink($path);

        return $rows;
    }

    /** @return array{0: Tournament, 1: TournamentMatch, 2: User, 3: User, 4: list<User>} */
    private function runningTournament(int $players = 2): array
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $referee = $this->staff(RoleName::Referee);
        $t = $this->tournament(['name' => 'Court Night', 'max_entrants' => 8], organizer: $organizer);
        app(TournamentService::class)->assignStaff($t, $referee, $admin, StaffRole::Referee);
        $people = [];
        for ($i = 0; $i < $players; $i++) {
            $people[] = $p = $this->player();
            app(VenueService::class)->checkIn(app(RegistrationService::class)->register($t->fresh(), $p), $organizer);
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $admin, TournamentStatus::RegistrationClosed);
        app(FixtureService::class)->generate($t, $organizer);
        app(FixtureService::class)->publish($t, $organizer);
        $match = TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->firstOrFail();

        return [$t->fresh(), $match, $referee, $organizer, $people];
    }
}
