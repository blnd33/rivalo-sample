<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\StaffRole;
use App\Enums\TournamentStatus;
use App\Models\Discipline;
use App\Models\Season;
use App\Models\Sport;
use App\Models\Tournament;
use App\Models\User;
use App\Services\RegistrationService;
use App\Services\TeamService;
use App\Services\TournamentService;
use App\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DEVELOPMENT SAMPLE DATA. Every row is flagged is_sample_data = true and every visible name is
 * flagged is_sample_data so the launch check and sitemap can tell it apart; names come from App\Support\DemoData. Refuses to run in production.
 *
 * Sample account password: taken from SAMPLE_DATA_PASSWORD in .env, or generated and printed once.
 */
class SampleDataSeeder extends Seeder
{
    public function run(TeamService $teams, TournamentService $tournaments, RegistrationService $registrations): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('SampleDataSeeder must never run in production.');
        }
        if (User::where('is_sample_data', true)->exists()) {
            $this->command?->warn('Sample data already present. Skipping.');

            return;
        }

        $password = env('SAMPLE_DATA_PASSWORD') ?: Str::password(16, symbols: false);

        $make = function (string $key, ?RoleName $role = null) use ($password): User {
            $user = User::create([
                'username' => DemoData::username($key),
                'email' => DemoData::email($key),
                'password' => $password,
                'display_name' => DemoData::name($key),
                'city' => DemoData::CITY,
            ]);
            $user->forceFill(['email_verified_at' => now(), 'is_sample_data' => true])->save();
            $user->assignRole(RoleName::Player->value);
            if ($role) {
                $user->assignRole($role->value);
            }

            return $user;
        };

        $admin = $make('sample_admin', RoleName::SuperAdmin);
        $organizer = $make('sample_organizer', RoleName::TournamentOrganizer);
        $referee = $make('sample_referee', RoleName::Referee);
        $make('sample_support', RoleName::SupportStaff);

        $players = collect(range(1, 12))->map(fn ($i) => $make(DemoData::player($i)));

        $padel = Discipline::where('slug', 'doubles')->firstOrFail();
        $nineBall = Discipline::where('slug', '9-ball')->firstOrFail();
        $sevens = Discipline::where('slug', '7v7')->firstOrFail();
        foreach ($players as $i => $p) {
            $p->disciplines()->sync($i % 2 === 0 ? [$padel->id, $nineBall->id] : [$sevens->id, $nineBall->id]);
        }

        // Two padel pairs (two-player teams) with accepted members.
        $padelSport = Sport::where('slug', 'padel')->firstOrFail();
        $pairs = [];
        foreach ([[0, 1], [2, 3]] as $n => [$a, $b]) {
            $team = $teams->create($players[$a], $padelSport, DemoData::TEAMS[$n]);
            $team->forceFill(['is_sample_data' => true])->save();
            $inv = $teams->invite($team, $players[$a], $players[$b]);
            $teams->acceptInvitation($inv, $players[$b]);
            $pairs[] = [$team, $players[$a], $players[$b]];
        }

        $season = Season::firstOrCreate(['name' => 'Season 2026'], [
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'status' => 'active',
        ]);

        $base = [
            'season_id' => $season->id,
            'timezone' => 'Asia/Baghdad',
            'city' => 'Erbil',
            'venue_name' => 'Erbil Sports Arena',
            'rules' => "Check in at the venue at least 30 minutes before your first match.\nA player or team more than 15 minutes late loses the match by walkover.\nThe referee's decision is final. Results count once the referee approves them.\nRespect your opponents, the staff and the venue.",
            'entry_fee_minor' => 0,
            'currency' => 'IQD',
            'funding_model' => 'free',
        ];

        $padelCup = $tournaments->create($admin, array_merge($base, [
            'name' => 'Padel Doubles Open',
            'discipline_id' => $padel->id,
            'registration_type' => 'pair',
            'min_entrants' => 4, 'max_entrants' => 8, 'roster_min' => 2, 'roster_max' => 2,
            'format' => 'single_elimination',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(10),
            'starts_at' => now()->addDays(14)->setTime(17, 0),
            'ends_at' => now()->addDays(14)->setTime(23, 0),
            'description' => 'Pairs padel under the lights. Single elimination and open to all levels. Bring your partner, or find one on this page.',
        ]));
        $tournaments->assignStaff($padelCup, $organizer, $admin, StaffRole::Organizer);
        $tournaments->assignStaff($padelCup, $referee, $admin, StaffRole::Referee);
        $tournaments->transition($padelCup, $admin, TournamentStatus::Published);
        $tournaments->transition($padelCup, $admin, TournamentStatus::RegistrationOpen);

        [$pairA, $capA, $mateA] = $pairs[0];
        $registrations->register($padelCup->fresh(), $capA, $pairA, [$capA->id, $mateA->id]);

        $cueNight = $tournaments->create($admin, array_merge($base, [
            'name' => '9-Ball Night',
            'discipline_id' => $nineBall->id,
            'registration_type' => 'individual',
            'min_entrants' => 4, 'max_entrants' => 4, 'roster_min' => 1, 'roster_max' => 1,
            'format' => 'round_robin',
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(5),
            'starts_at' => now()->addDays(7)->setTime(19, 0),
            'description' => 'A fast 9-ball night for four players. Round robin, race to five. If it is full, join the waitlist.',
        ]));
        $tournaments->assignStaff($cueNight, $organizer, $admin, StaffRole::Organizer);
        $tournaments->transition($cueNight, $admin, TournamentStatus::Published);
        $tournaments->transition($cueNight, $admin, TournamentStatus::RegistrationOpen);
        foreach ($players->take(5) as $p) {
            $registrations->register($cueNight->fresh(), $p); // 5th player is waitlisted
        }

        $sevensCup = $tournaments->create($admin, array_merge($base, [
            'name' => '7v7 League Cup',
            'discipline_id' => $sevens->id,
            'registration_type' => 'team',
            'min_entrants' => 4, 'max_entrants' => 8, 'roster_min' => 7, 'roster_max' => 7, 'substitutes_max' => 5,
            'format' => 'groups_knockout',
            'registration_opens_at' => now()->addDays(3),
            'registration_closes_at' => now()->addDays(20),
            'starts_at' => now()->addDays(30)->setTime(16, 0),
            'description' => 'Seven-a-side league cup with a group stage and knockouts. Registration opens soon.',
        ]));
        $tournaments->transition($sevensCup, $admin, TournamentStatus::Published);

        // A paid-entry draft demonstrates the compliance gate: it cannot be published while
        // paid_entry_participation is disabled.
        $paidDraft = $tournaments->create($admin, array_merge($base, [
            'name' => 'Paid Entry Cup (draft)',
            'discipline_id' => $nineBall->id,
            'registration_type' => 'individual',
            'min_entrants' => 2, 'max_entrants' => 16, 'roster_min' => 1, 'roster_max' => 1,
            'format' => 'single_elimination',
            'entry_fee_minor' => 10000,
            'funding_model' => 'player_funded',
            'prize_rules' => 'Prizes are announced before registration opens.',
            'starts_at' => now()->addDays(40),
        ]));

        Tournament::whereKey([$padelCup->id, $cueNight->id, $sevensCup->id, $paidDraft->id])->update(['is_sample_data' => true]);

        $this->command?->info('Sample data created. All sample accounts use the password: '.$password);
        $this->command?->info('Admin: username admin (email sample_admin@sample.rivalo.test). Players sign in with their username, e.g. aram.karim (see App\\Support\\DemoData).');
    }
}
