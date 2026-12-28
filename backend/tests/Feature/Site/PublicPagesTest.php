<?php

namespace Tests\Feature\Site;

use App\Enums\MatchStatus;
use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Models\Page;
use App\Models\PointsRuleSet;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\FixtureService;
use App\Services\MatchHistoryService;
use App\Services\PageService;
use App\Services\PlayerStatsService;
use App\Services\PointsService;
use App\Services\RegistrationService;
use App\Services\ResultService;
use App\Services\TeamService;
use App\Services\TeamStandingsService;
use App\Services\TournamentService;
use App\Services\VenueService;
use Tests\TestCase;

/**
 * Public website pages from Phase 3: news, policy pages, match, rankings, team and player
 * profile, plus sitemap.xml and robots.txt. Each works signed out, shows only what the app's
 * whitelisted API shows, and never puts a private field in the HTML or the preview-card tags.
 */
class PublicPagesTest extends TestCase
{
    // ---------------------------------------------------------------- News

    public function test_news_lists_published_articles_and_filters_by_category(): void
    {
        $this->article(['title' => 'Pilot weekend announced', 'category' => 'announcement']);
        $this->article(['title' => 'How check-in works', 'category' => 'guide']);
        $this->article(['title' => 'Unreleased draft', 'status' => 'draft']);
        $this->article(['title' => 'Scheduled for later', 'published_at' => now()->addDay()]);
        $this->article(['title' => 'Arabic only story', 'locale' => 'ar']);

        $this->get('/news')->assertOk()
            ->assertSee('Pilot weekend announced')
            ->assertSee('How check-in works')
            ->assertDontSee('Unreleased draft')
            ->assertDontSee('Scheduled for later')
            ->assertDontSee('Arabic only story');

        $this->get('/news?category=guide')->assertOk()->assertSee('How check-in works')->assertDontSee('Pilot weekend announced');
        $this->get('/news?lang=ar')->assertOk()->assertSee('Arabic only story');
    }

    public function test_an_article_has_a_preview_card_and_no_staff_fields(): void
    {
        $author = $this->staff(RoleName::ContentEditor, ['display_name' => 'Hidden Editor', 'email' => 'editor-private@example.test']);
        $t = $this->tournament(['name' => 'Linked Open']);
        $a = $this->article([
            'title' => 'Results are in',
            'summary' => 'Who won the Linked Open.',
            'body' => "Final day\nThe final went to five racks.\n• Fair play award: everyone",
            'tournament_id' => $t->id,
        ]);
        $a->forceFill(['author_id' => $author->id])->save();

        $html = $this->get("/news/{$a->slug}")->assertOk()
            ->assertSee('<meta property="og:title" content="Results are in">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:description" content="Who won the Linked Open.">', false)
            ->assertSee('<h2 class="t-headline mb-2">Final day</h2>', false)
            ->assertSee('Fair play award: everyone')
            ->assertSee(route('tournaments.show', $t->slug), false)
            ->getContent();

        $this->assertStringNotContainsString('Hidden Editor', $html);
        $this->assertStringNotContainsString('editor-private@example.test', $html);
    }

    public function test_unpublished_articles_answer_not_found_and_links_to_draft_tournaments_are_left_out(): void
    {
        $draft = $this->article(['status' => 'draft']);
        $future = $this->article(['published_at' => now()->addDay()]);
        $this->get("/news/{$draft->slug}")->assertNotFound();
        $this->get("/news/{$future->slug}")->assertNotFound();

        $hidden = $this->tournament(['name' => 'Secret Draft Cup'], TournamentStatus::Draft);
        $a = $this->article(['tournament_id' => $hidden->id]);
        $this->get("/news/{$a->slug}")->assertOk()->assertDontSee('Secret Draft Cup')->assertDontSee($hidden->slug);
    }

    public function test_article_text_is_escaped(): void
    {
        $a = $this->article(['body' => 'Look <script>alert(1)</script> here.']);

        $this->get("/news/{$a->slug}")->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    // ---------------------------------------------------------------- Policy pages

    public function test_policy_pages_show_only_the_published_version_with_its_review_status(): void
    {
        $terms = Page::where('slug', Page::TERMS)->firstOrFail();
        $this->get('/legal/terms')->assertNotFound()->assertSee('Not published yet');
        $this->get('/legal/anything-else')->assertNotFound();

        $editor = $this->staff(RoleName::ContentEditor);
        app(PageService::class)->publish($terms, $editor, 'First draft for the pilot.');
        app(PageService::class)->saveDraft($terms->fresh(), $editor, [
            'title_translations' => ['en' => 'Terms of use'],
            'body_translations' => ['en' => 'Unpublished staff wording.'],
        ]);

        $this->get('/legal/terms')->assertOk()
            ->assertSee('Draft: pending legal review')
            ->assertSee('Version 1')
            ->assertDontSee('Unpublished staff wording.');
        $this->get('/legal/terms?lang=ar')->assertOk()
            ->assertSee(__('Not translated yet. Showing the English text.', [], 'ar'))
            ->assertSee('dir="ltr" lang="en"', false);

        app(PageService::class)->recordLegalReview($terms->fresh(), $this->staff(RoleName::SuperAdmin), 'A. Lawyer', 'Written approval');
        $this->get('/legal/terms')->assertOk()->assertDontSee('Draft: pending legal review');
    }

    public function test_sign_up_and_the_footer_link_to_the_policy_pages(): void
    {
        $this->get('/sign-up')->assertOk()
            ->assertSee(route('legal.show', 'terms'), false)
            ->assertSee(route('legal.show', 'privacy'), false)
            ->assertSee(route('legal.show', 'community-guidelines'), false);
        $this->get('/')->assertOk()
            ->assertSee(route('legal.show', 'privacy'), false)
            ->assertSee(route('rankings'), false)
            ->assertSee(route('news.index'), false);
    }

    // ---------------------------------------------------------------- Match and rankings

    public function test_a_match_page_shows_the_approved_score_and_drafts_stay_hidden(): void
    {
        [$t, $match] = $this->playedTournament();

        $html = $this->get("/matches/{$match->id}")->assertOk()
            ->assertSee('Approved by a referee.')
            ->assertSee($t->name)
            ->assertSee('Winner')
            ->assertSee(route('tournaments.fixtures', $t->slug), false)
            ->getContent();
        foreach ($this->privateBits() as $private) {
            $this->assertStringNotContainsString($private, $html);
        }

        // Fixture cards open the match page.
        $this->get("/tournaments/{$t->slug}/fixtures")->assertOk()->assertSee(route('matches.show', $match->id), false);

        $t->forceFill(['status' => TournamentStatus::Draft])->save();
        $this->get("/matches/{$match->id}")->assertNotFound();
        $this->get('/matches/999999')->assertNotFound();
    }

    public function test_rankings_list_points_with_names_as_each_player_allows(): void
    {
        [$t] = $this->playedTournament();
        $winner = User::where('display_name', 'Ranked Winner')->firstOrFail();
        $discipline = $t->discipline()->with('sport')->first();
        $query = ['sport' => $discipline->sport->slug, 'discipline' => $discipline->slug];

        $html = $this->get(route('rankings', $query))->assertOk()
            ->assertSee('Ranked Winner')
            ->assertSee(route('profile.show', $winner->username), false)
            ->assertDontSee('No points table is published')
            ->getContent();
        foreach ($this->privateBits() as $private) {
            $this->assertStringNotContainsString($private, $html);
        }

        // A player who hides their display name appears by username only.
        $winner->forceFill(['privacy' => ['show_display_name' => false] + User::DEFAULT_PRIVACY])->save();
        $this->get(route('rankings', $query))->assertOk()->assertDontSee('Ranked Winner')->assertSee($winner->username);

        $this->get(route('rankings', $query + ['season' => 'all']))->assertOk()->assertSee($winner->username);
        // Picking only the sport opens its discipline that has points.
        $this->get(route('rankings', ['sport' => $discipline->sport->slug]))->assertOk()->assertSee($winner->username);
        $this->actingAs($winner, 'player')->get(route('rankings', $query))->assertOk()->assertSee('bg-accent/10', false);
    }

    public function test_rankings_have_a_team_table_from_approved_results(): void
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $referee = $this->staff(RoleName::Referee);
        $t = $this->tournament(['discipline' => 'doubles', 'name' => 'Pairs Night', 'max_entrants' => 4], organizer: $organizer);
        app(TournamentService::class)->assignStaff($t, $referee, $admin, StaffRole::Referee);

        $teams = [];
        foreach (['Net Rushers', 'Wall Masters'] as $name) {
            $team = $this->teamWithMembers('padel', 1);
            $team->forceFill(['name' => $name])->save();
            $members = $team->activeMemberships()->pluck('user_id')->all();
            $entry = app(RegistrationService::class)->register($t->fresh(), $team->captain, $team, $members);
            app(VenueService::class)->checkIn($entry, $organizer);
            $teams[$name] = $team;
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $admin, TournamentStatus::RegistrationClosed);
        app(FixtureService::class)->generate($t, $organizer);
        app(FixtureService::class)->publish($t, $organizer);
        $match = TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->firstOrFail();
        $winnerTeam = $match->participants()->where('slot', 1)->first()->entry->team;
        $loserTeam = $match->participants()->where('slot', 2)->first()->entry->team;

        // A result waiting for the referee does not count yet.
        app(ResultService::class)->submit($match->fresh(), $referee, ['outcome' => 'normal', 'slot1' => 6, 'slot2' => 3]);
        $this->assertSame([], app(TeamStandingsService::class)->table($t->discipline_id));

        app(ResultService::class)->submit($match->fresh(), $referee, ['outcome' => 'normal', 'slot1' => 6, 'slot2' => 3, 'approve' => true]);
        app(PointsService::class)->finalize($t->fresh(), $organizer);

        $rows = app(TeamStandingsService::class)->table($t->discipline_id);
        $this->assertSame([$winnerTeam->name, 1, 1, 0, 1], [$rows[0]['name'], $rows[0]['rank'], $rows[0]['won'], $rows[0]['lost'], $rows[0]['titles']]);
        $this->assertSame([$loserTeam->name, 2, 0, 1, 0], [$rows[1]['name'], $rows[1]['rank'], $rows[1]['won'], $rows[1]['lost'], $rows[1]['titles']]);

        $this->get('/rankings?sport=padel&discipline=doubles&view=teams')->assertOk()
            ->assertSee('Teams')->assertSeeInOrder([$winnerTeam->name, $loserTeam->name])
            ->assertSee('/teams/'.$winnerTeam->slug, false);
        // The team captain sees their own team marked.
        $this->actingAs($winnerTeam->captain, 'player')->get('/rankings?sport=padel&discipline=doubles&view=teams')->assertSee('Your team');

        // Disbanded teams leave the table; one-player disciplines have no team switch.
        $loserTeam->forceFill(['status' => 'disbanded', 'disbanded_at' => now()])->save();
        $this->assertCount(1, app(TeamStandingsService::class)->table($t->discipline_id));
        $this->get('/rankings?sport=billiards&discipline=9-ball&view=teams')->assertOk()->assertDontSee('Wall Masters');
    }

    public function test_rankings_say_so_when_no_points_table_is_published(): void
    {
        $this->get('/rankings')->assertOk()
            ->assertSee('No points table is published for this discipline yet.')
            ->assertSee('No points yet');
    }

    // ---------------------------------------------------------------- Teams and profiles

    public function test_a_team_page_shows_the_roster_but_no_invitations_or_contacts(): void
    {
        $captain = $this->player(['display_name' => 'Cap Tain', 'email' => 'cap-private@example.test']);
        $team = $this->teamWithMembers('padel', 1, $captain);
        $invited = $this->player(['display_name' => 'Still Invited']);
        app(TeamService::class)->invite($team, $captain, $invited);

        foreach ([null, $captain] as $viewer) {
            $request = $viewer ? $this->actingAs($viewer, 'player') : $this;
            $html = $request->get("/teams/{$team->slug}")->assertOk()
                ->assertSee($team->name)
                ->assertSee('Cap Tain')
                ->assertSee('Captain')
                ->assertSee(route('profile.show', $captain->username), false)
                ->assertDontSee('Still Invited')
                ->getContent();
            $this->assertStringNotContainsString('cap-private@example.test', $html);
        }
        $this->get('/teams/no-such-team')->assertNotFound();
    }

    public function test_a_profile_follows_the_players_privacy_settings(): void
    {
        $player = $this->player([
            'username' => 'pubpro',
            'display_name' => 'Public Pro',
            'city' => 'Erbil Hidden City',
            'email' => 'pro-private@example.test',
            'phone' => '+9647501234567',
        ]);
        $team = app(TeamService::class)->create($player, $this->sport('padel'), 'Pro Pair');

        $html = $this->get('/u/pubpro')->assertOk()
            ->assertSee('Public Pro')
            ->assertSee('<meta property="og:type" content="profile">', false)
            ->assertSee('Pro Pair')
            ->assertSee(route('teams.show', $team->slug), false)
            ->getContent();
        // City is hidden by default; contact details never show.
        foreach (['Erbil Hidden City', 'pro-private@example.test', '+9647501234567', '7501234567'] as $private) {
            $this->assertStringNotContainsString($private, $html);
        }

        $player->forceFill(['privacy' => ['show_display_name' => false, 'show_city' => true, 'show_teams' => false, 'show_tournament_history' => false]])->save();
        $this->get('/u/pubpro')->assertOk()
            ->assertDontSee('Public Pro')
            ->assertSee('Erbil Hidden City')
            ->assertDontSee('Pro Pair')
            ->assertSee("Hidden by this player's privacy settings.")
            ->assertDontSee('>Points<', false);

        $this->actingAs($player, 'player')->get('/u/pubpro')->assertOk()->assertSee('This is how other people see your profile.');
    }

    public function test_a_profile_shows_career_totals_from_verified_results_only(): void
    {
        [$t] = $this->playedTournament();
        $winner = User::where('display_name', 'Ranked Winner')->firstOrFail();
        $runnerUp = User::where('display_name', 'Ranked Runner-up')->firstOrFail();

        // One approved win worth 10 points; the tournament is not completed yet.
        $this->assertSame(['points' => 10, 'tournaments' => 0, 'wins' => 1], app(PlayerStatsService::class)->summary($winner));
        $this->assertSame(['points' => 0, 'tournaments' => 0, 'wins' => 0], app(PlayerStatsService::class)->summary($runnerUp));

        $t->forceFill(['status' => TournamentStatus::Completed])->save();
        $this->assertSame(['points' => 10, 'tournaments' => 1, 'wins' => 1], app(PlayerStatsService::class)->summary($winner));
        $this->assertSame(1, app(PlayerStatsService::class)->summary($runnerUp)['tournaments']);

        $this->get('/u/'.$winner->username)->assertOk()->assertSeeInOrder(['10', 'Points', '1', 'Tournaments', '1', 'Wins']);
        $this->actingAs($winner, 'player')->get('/me')->assertOk()->assertSeeInOrder(['Points', 'Tournaments', 'Wins']);
        $this->getJson('/api/v1/users/'.$winner->username)->assertOk()->assertJsonPath('data.stats', ['points' => 10, 'tournaments' => 1, 'wins' => 1]);

        // Totals reveal results, so they follow the tournament-history privacy setting.
        $winner->forceFill(['privacy' => ['show_tournament_history' => false] + User::DEFAULT_PRIVACY])->save();
        auth('player')->logout();
        $this->get('/u/'.$winner->username)->assertOk()->assertDontSee('Wins');
        $this->getJson('/api/v1/users/'.$winner->username)->assertOk()->assertJsonPath('data.stats', null);
    }

    public function test_a_profile_lists_approved_matches_and_head_to_head_records(): void
    {
        [$t, $match] = $this->playedTournament();
        $winner = User::where('display_name', 'Ranked Winner')->firstOrFail();
        $runnerUp = User::where('display_name', 'Ranked Runner-up')->firstOrFail();

        $mine = app(MatchHistoryService::class)->recent($winner);
        $this->assertCount(1, $mine);
        // Opponents are named as on the bracket (the entry's name).
        $opponent = $match->participants()->where('slot', 2)->first()->entry->display_name;
        $this->assertSame(['win', '5 – 2', $opponent], [$mine[0]['outcome'], $mine[0]['score_line'], $mine[0]['opponent']]);
        // The loser sees the same match from their side: their score first.
        $theirs = app(MatchHistoryService::class)->recent($runnerUp);
        $this->assertSame(['loss', '2 – 5'], [$theirs[0]['outcome'], $theirs[0]['score_line']]);

        $this->get('/u/'.$winner->username)->assertOk()->assertSee('Recent matches')->assertSee('vs '.$opponent);
        $this->getJson('/api/v1/users/'.$winner->username)->assertOk()->assertJsonPath('data.recent_matches.0.outcome', 'win');

        $h2h = app(MatchHistoryService::class)->headToHead($winner, $runnerUp);
        $this->assertSame([1, 0, 0], [$h2h['wins'], $h2h['losses'], $h2h['draws']]);
        $this->get("/u/{$runnerUp->username}/vs/{$winner->username}")->assertOk()
            ->assertSee('Head-to-head')->assertSee('2 – 5');
        $this->get("/u/{$winner->username}/vs/{$winner->username}")->assertNotFound();

        // A result waiting for the referee is not history yet.
        $this->assertSame(1, count(app(MatchHistoryService::class)->recent($winner)));

        // Hidden tournament history hides matches and head-to-head too.
        $winner->forceFill(['privacy' => ['show_tournament_history' => false] + User::DEFAULT_PRIVACY])->save();
        $this->get('/u/'.$winner->username)->assertOk()->assertDontSee('vs '.$opponent);
        $this->get("/u/{$runnerUp->username}/vs/{$winner->username}")->assertOk()
            ->assertSee('keeps their results private')->assertDontSee('2 – 5');
        foreach ($this->privateBits() as $bit) {
            $this->get("/u/{$runnerUp->username}/vs/{$winner->username}")->assertDontSee($bit);
        }
    }

    // ---------------------------------------------------------------- Event pages

    public function test_a_live_tournament_refreshes_itself_and_has_a_venue_screen(): void
    {
        [$t, $match] = $this->playedTournament();
        $t->forceFill(['status' => TournamentStatus::InProgress])->save();

        $this->get("/tournaments/{$t->slug}/fixtures")->assertOk()->assertSee('data-live-region="fixtures"', false)->assertSee('data-live ', false);
        $this->get("/tournaments/{$t->slug}/tv")->assertOk()
            ->assertSee('Latest results')->assertSee('Ranked Winner')->assertSee('5 – 2')->assertSee('noindex', false);
        // The approved match has a share card; finished events stop refreshing.
        $this->get("/matches/{$match->id}")->assertOk()->assertSee('data-share-card', false);
        $t->forceFill(['status' => TournamentStatus::Completed])->save();
        $this->get("/tournaments/{$t->slug}/fixtures")->assertOk()->assertDontSee('data-live ', false);

        $draft = $this->tournament(status: TournamentStatus::Draft);
        $this->get("/tournaments/{$draft->slug}/tv")->assertNotFound();
        $this->get("/tournaments/{$draft->slug}/calendar.ics")->assertNotFound();
    }

    public function test_a_tournament_can_be_added_to_a_calendar(): void
    {
        $t = $this->tournament(['name' => 'Calendar, Cup; Night', 'venue_name' => 'Hall 2', 'city' => 'Duhok', 'starts_at' => now()->addDays(3)->setTime(18, 0), 'ends_at' => now()->addDays(3)->setTime(22, 0)]);

        $ics = $this->get("/tournaments/{$t->slug}/calendar.ics")->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString('SUMMARY:Calendar\, Cup\; Night', $ics);
        $this->assertStringContainsString('LOCATION:Hall 2\, Duhok', $ics);
        $this->assertStringContainsString('DTSTART:'.$t->starts_at->utc()->format('Ymd\THis\Z'), $ics);
        $this->assertStringContainsString('DTEND:', $ics);
        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }
        $this->get("/tournaments/{$t->slug}")->assertSee('Add to calendar');
    }

    public function test_tournaments_can_be_filtered_by_city_and_date(): void
    {
        $this->tournament(['name' => 'Duhok Tonight', 'city' => 'Duhok', 'starts_at' => now()->addHours(2)]);
        $this->tournament(['name' => 'Duhok Next Month', 'city' => 'duhok', 'starts_at' => now()->addDays(20)]);
        $this->tournament(['name' => 'Erbil This Week', 'city' => 'Erbil', 'starts_at' => now()->addDays(4)]);

        $this->get('/tournaments')->assertOk()->assertSee('All cities')->assertSeeInOrder(['Duhok', 'Erbil']);
        $this->get('/tournaments?city=DUHOK')->assertOk()
            ->assertSee('Duhok Tonight')->assertSee('Duhok Next Month')->assertDontSee('Erbil This Week');
        $this->get('/tournaments?when=week')->assertOk()
            ->assertSee('Duhok Tonight')->assertSee('Erbil This Week')->assertDontSee('Duhok Next Month');
        $this->get('/tournaments?city=Duhok&when=today')->assertOk()
            ->assertSee('Duhok Tonight')->assertDontSee('Duhok Next Month')->assertDontSee('Erbil This Week');
        $this->get('/tournaments?city=Nowhere')->assertOk()->assertSee('Erbil This Week'); // unknown city: no filter
        $this->get('/tournaments?when=year')->assertSessionHasErrors('when');
        $this->getJson('/api/v1/tournaments?city=erbil&when=week')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_suspended_and_deleted_accounts_have_no_profile(): void
    {
        $this->player(['username' => 'gone_one', 'status' => UserStatus::Suspended]);
        $this->get('/u/gone_one')->assertNotFound();
        $this->get('/u/nobody_by_that_name')->assertNotFound();
    }

    // ---------------------------------------------------------------- Search engines

    public function test_robots_keeps_private_areas_out_and_points_to_the_sitemap(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->getContent();

        foreach (['Disallow: /admin', 'Disallow: /seller', 'Disallow: /me', 'Disallow: /api/'] as $line) {
            $this->assertStringContainsString($line, $robots);
        }
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $robots);
    }

    public function test_the_sitemap_lists_public_pages_only(): void
    {
        $open = $this->tournament(['name' => 'Listed Open']);
        $draft = $this->tournament(['name' => 'Draft Cup'], TournamentStatus::Draft);
        $sample = $this->tournament(['name' => 'Sample Cup']);
        $sample->forceFill(['is_sample_data' => true])->save();
        $article = $this->article();
        $hidden = $this->article(['status' => 'draft']);
        app(PageService::class)->publish(Page::where('slug', Page::PRIVACY)->firstOrFail(), $this->staff(RoleName::ContentEditor), 'Pilot');

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString(route('tournaments.show', $open->slug), $xml);
        $this->assertStringContainsString(route('news.show', $article->slug), $xml);
        $this->assertStringContainsString(route('legal.show', 'privacy'), $xml);
        $this->assertStringContainsString(route('rankings'), $xml);
        $this->assertStringNotContainsString($draft->slug, $xml);
        $this->assertStringNotContainsString($sample->slug, $xml);
        $this->assertStringNotContainsString($hidden->slug, $xml);
        $this->assertStringNotContainsString(route('legal.show', 'terms'), $xml);
        $this->assertStringNotContainsString('/u/', $xml);
    }

    public function test_new_pages_render_in_arabic_and_kurmanji(): void
    {
        $this->article(['title' => 'Bilingual story']);
        $this->player(['username' => 'lang_user']);

        foreach (['/news', '/rankings', '/u/lang_user'] as $path) {
            $this->get($path.'?lang=ar')->assertOk()->assertSee('<html lang="ar" dir="rtl" data-theme="dark">', false);
            $this->get($path.'?lang=kmr')->assertOk()->assertSee('<html lang="ku" dir="ltr" data-theme="dark">', false);
        }
        $this->get('/rankings?lang=ar')->assertSee(__('How rankings work', [], 'ar'));
    }

    // ---------------------------------------------------------------- Helpers

    private function article(array $overrides = []): NewsArticle
    {
        $article = new NewsArticle(array_merge([
            'title' => 'Story '.uniqid(),
            'summary' => 'Short summary',
            'body' => 'First paragraph.'."\n\n".'Second paragraph.',
            'category' => 'announcement',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ], $overrides));
        $article->save();

        return $article;
    }

    /**
     * A 9-ball knockout of two checked-in players under a published points table, with the
     * only match approved: "Ranked Winner" beat "Ranked Runner-up" 5–2.
     *
     * @return array{0: Tournament, 1: TournamentMatch}
     */
    private function playedTournament(): array
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $organizer = $this->staff(RoleName::TournamentOrganizer);
        $referee = $this->staff(RoleName::Referee);
        $t = $this->tournament(['name' => 'Ranking Night', 'format' => 'single_elimination', 'max_entrants' => 8, 'min_entrants' => 2, 'ranking_eligible' => true], organizer: $organizer);
        app(TournamentService::class)->assignStaff($t, $referee, $admin, StaffRole::Referee);

        foreach ([
            ['display_name' => 'Ranked Winner', 'email' => 'winner-private@example.test', 'phone' => '+9647700000001'],
            ['display_name' => 'Ranked Runner-up', 'email' => 'runner-private@example.test', 'phone' => '+9647700000002'],
        ] as $attributes) {
            app(VenueService::class)->checkIn(app(RegistrationService::class)->register($t->fresh(), $this->player($attributes)), $organizer);
        }
        $t = app(TournamentService::class)->transition($t->fresh(), $admin, TournamentStatus::RegistrationClosed);

        $set = PointsRuleSet::create(['name' => 'Test table', 'discipline_id' => $t->discipline_id]);
        $set->rules()->create(['trigger' => 'match_win', 'points' => 10, 'eligible_outcomes' => ['normal']]);
        app(PointsService::class)->publish($set, $admin, 'Owner approved test table');
        app(PointsService::class)->assignToTournament($t, $set, $admin);

        app(FixtureService::class)->generate($t, $organizer);
        app(FixtureService::class)->publish($t, $organizer);
        $match = TournamentMatch::where('tournament_id', $t->id)->where('status', MatchStatus::Ready->value)->firstOrFail();

        // The winner is whoever sits in slot 1; name the players after the result.
        $slot1 = $match->participants()->where('slot', 1)->first()->entry->activeMembers()->first()->user;
        $slot2 = $match->participants()->where('slot', 2)->first()->entry->activeMembers()->first()->user;
        if ($slot1->display_name !== 'Ranked Winner') {
            [$a, $b] = [$slot1->display_name, $slot2->display_name];
            $slot1->forceFill(['display_name' => $b])->save();
            $slot2->forceFill(['display_name' => $a])->save();
        }
        app(ResultService::class)->submit($match->fresh(), $referee, ['outcome' => 'normal', 'slot1' => 5, 'slot2' => 2, 'approve' => true]);

        return [$t->fresh(), $match->fresh()];
    }

    /** @return list<string> */
    private function privateBits(): array
    {
        return ['winner-private@example.test', 'runner-private@example.test', '+9647700000001', '+9647700000002', '7700000001'];
    }
}
