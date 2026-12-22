<?php

namespace Tests\Feature\Competition;

use App\Enums\MatchStatus;
use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Filament\Pages\TournamentFixtures;
use App\Models\AuditLog;
use App\Models\MatchResult;
use App\Models\ResultEvidence;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\EvidenceService;
use App\Services\FixtureService;
use App\Services\RegistrationService;
use App\Services\ResultService;
use App\Services\TournamentService;
use App\Services\VenueService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Result photos: attached when players send a result or a dispute; private to the match. */
class ResultEvidenceTest extends TestCase
{
    private User $admin;

    private User $organizer;

    private User $referee;

    /** @var list<User> */
    private array $players = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local', ['serve' => true]);
        $this->admin = $this->staff(RoleName::SuperAdmin);
        $this->organizer = $this->staff(RoleName::TournamentOrganizer);
        $this->referee = $this->staff(RoleName::Referee);
    }

    /** A published 2-player knockout: one match, ready to play. */
    private function readyMatch(): TournamentMatch
    {
        $t = $this->tournament(['format' => 'single_elimination', 'max_entrants' => 8, 'min_entrants' => 2], organizer: $this->organizer);
        app(TournamentService::class)->assignStaff($t, $this->referee, $this->admin, StaffRole::Referee);
        foreach ([1, 2] as $i) {
            $p = $this->player();
            $entry = app(RegistrationService::class)->register($t->fresh(), $p);
            app(VenueService::class)->checkIn($entry, $this->organizer);
            $this->players[] = $p;
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $this->admin, TournamentStatus::RegistrationClosed);
        app(FixtureService::class)->generate($t->fresh(), $this->organizer);
        app(FixtureService::class)->publish($t->fresh(), $this->organizer);

        return TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->firstOrFail();
    }

    private function photo(string $name = 'board.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 1200, 900);
    }

    public function test_a_player_sends_a_result_with_photos_from_the_website(): void
    {
        $match = $this->readyMatch();
        $this->actingAs($this->players[0], 'player');

        $this->get(route('matches.show', $match))->assertOk()->assertSee(['Send the result', 'Photos']);
        $this->post(route('matches.result', $match), [
            'outcome' => 'normal', 'slot1' => 7, 'slot2' => 4, 'note' => 'Race to 7',
            'photos' => [$this->photo(), $this->photo('sheet.png')],
        ])->assertRedirect(route('matches.show', $match))->assertSessionHas('status');

        $result = MatchResult::where('match_id', $match->id)->firstOrFail();
        $this->assertSame('submitted', $result->status->value);
        $photos = $result->evidence;
        $this->assertCount(2, $photos);
        foreach ($photos as $e) {
            $this->assertSame('image/jpeg', $e->mime);
            $this->assertStringStartsWith('evidence/', $e->path);
            $this->assertSame($this->players[0]->id, $e->uploaded_by_id);
            Storage::disk('local')->assertExists($e->path);
        }
        $this->assertSame(2, AuditLog::where('action', 'result.submitted')->latest('id')->first()->new_values['photos']);

        // Both players and the referee see the photos; others do not.
        $this->get(route('matches.show', $match))->assertSee('Photos sent with the result');
        $this->actingAs($this->players[1], 'player')->get(route('matches.show', $match))->assertSee('Photos sent with the result');
        $this->actingAs($this->player(), 'player')->get(route('matches.show', $match))->assertDontSee('Photos sent with the result');
        $this->assertTrue(app(EvidenceService::class)->canView($this->referee, $match));
        $this->assertFalse(app(EvidenceService::class)->canView($this->player(), $match));
    }

    public function test_photo_links_are_signed_and_expire(): void
    {
        // The real private disk (its signed-link route), in a throwaway folder.
        $root = storage_path('framework/testing/evidence-'.uniqid());
        config(['filesystems.disks.local.root' => $root]);
        Storage::forgetDisk('local');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));

        $match = $this->readyMatch();
        app(ResultService::class)->submit($match, $this->players[0], ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0], [$this->photo()]);
        $e = ResultEvidence::firstOrFail();

        $url = $e->temporaryUrl();
        $this->assertStringContainsString('signature=', $url);
        $this->get($url)->assertOk();
        $this->get(strtok($url, '?'))->assertForbidden();
    }

    public function test_too_many_or_wrong_files_are_refused_and_nothing_is_saved(): void
    {
        $match = $this->readyMatch();
        $this->actingAs($this->players[0], 'player');

        $this->post(route('matches.result', $match), ['outcome' => 'normal', 'slot1' => 1, 'slot2' => 0, 'photos' => array_map(fn () => $this->photo(), range(1, 4))])
            ->assertSessionHasErrors('photos');
        $this->post(route('matches.result', $match), ['outcome' => 'normal', 'slot1' => 1, 'slot2' => 0, 'photos' => [UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')]])
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, MatchResult::where('match_id', $match->id)->count());
        $this->assertSame(0, ResultEvidence::count());
    }

    public function test_photos_are_removed_when_the_submission_is_refused(): void
    {
        $match = $this->readyMatch();
        $outsider = $this->player();

        $this->actingAs($outsider, 'player')
            ->post(route('matches.result', $match), ['outcome' => 'normal', 'slot1' => 1, 'slot2' => 0, 'photos' => [$this->photo()]])
            ->assertRedirect(route('matches.show', $match).'#result')->assertSessionHasErrors('result');

        $this->assertSame(0, ResultEvidence::count());
        $this->assertSame([], Storage::disk('local')->allFiles('evidence'));
    }

    public function test_the_app_sends_photos_with_a_result(): void
    {
        $match = $this->readyMatch();

        $this->actingAs($this->players[1], 'sanctum')
            ->post("/api/v1/matches/{$match->id}/results", ['outcome' => 'normal', 'slot1' => 0, 'slot2' => 3, 'photos' => [$this->photo()]], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonCount(1, 'data.photos.pending');

        $this->assertSame(1, ResultEvidence::count());
    }

    public function test_a_player_disputes_an_approved_result_with_a_photo(): void
    {
        $match = $this->readyMatch();
        app(ResultService::class)->submit($match, $this->referee, ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0, 'approve' => true]);

        $this->actingAs($this->players[1], 'player');
        $this->get(route('matches.show', $match))->assertSee('Is this result wrong?');
        $this->post(route('matches.dispute', $match), ['reason' => 'The score was 1-2, see the sheet.', 'photos' => [$this->photo()]])
            ->assertRedirect(route('matches.show', $match))->assertSessionHas('status');

        $e = ResultEvidence::firstOrFail();
        $this->assertNotNull($e->result_dispute_id);
        $this->assertSame($match->fresh()->approvedResult->id, $e->match_result_id);
        $this->get(route('matches.show', $match))->assertSee('Your dispute is being reviewed by a referee.');
    }

    public function test_referees_see_the_photos_in_fixtures_and_results(): void
    {
        $match = $this->readyMatch();
        app(ResultService::class)->submit($match, $this->players[0], ['outcome' => 'normal', 'slot1' => 2, 'slot2' => 0], [$this->photo()]);

        $this->actingAs($this->referee);
        Livewire::test(TournamentFixtures::class, ['tournamentId' => $match->tournament_id])
            ->assertSee('Waiting for review')
            ->assertSee('alt="Result photo 1"', false);
    }
}
