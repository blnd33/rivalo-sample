<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Achievement;
use App\Models\MvpVote;
use App\Models\Tournament;
use App\Models\TournamentEntryMember;
use App\Models\User;
use App\Models\UserAchievement;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Player of the tournament. When final placements are confirmed, everyone who played may vote
 * for one other player of the same tournament, for VOTE_HOURS. Votes stay secret until the vote
 * closes. The most votes wins; a tie goes to the player who finished higher, then to the player
 * who reached that total first. With no votes there is no award.
 *
 * The winner is kept on the tournament (mvp_user_id), listed on their profile and, the first
 * time, given the "Player of the tournament" badge.
 */
class MvpService
{
    public const VOTE_HOURS = 48;

    public const BADGE_KEY = 'player_of_the_tournament';

    /** Badge definition (also created by AchievementsSeeder). */
    public const BADGE = [
        'name' => 'Player of the tournament',
        'name_translations' => ['ar' => 'أفضل لاعب في البطولة', 'kmr' => 'Lîstikvanê tûrnûvayê'],
        'description' => 'Voted best player of a tournament by the other players.',
        'description_translations' => ['ar' => 'اختاره اللاعبون الآخرون أفضل لاعب في بطولة.', 'kmr' => 'Lîstikvanên din ew wek lîstikvanê herî baş ê tûrnûvayekê hilbijartin.'],
        'icon' => 'star',
        'criteria_type' => 'manual',
        'threshold' => 1,
        'sort_order' => 80,
        'status' => 'active',
    ];

    public function __construct(private readonly Notifier $notifier) {}

    public function closesAt(Tournament $t): ?Carbon
    {
        return $t->placements_finalized_at?->copy()->addHours(self::VOTE_HOURS);
    }

    public function isOpen(Tournament $t): bool
    {
        return $t->status === TournamentStatus::Completed && $t->placements_finalized_at
            && ! $t->mvp_decided_at && now()->lt($this->closesAt($t));
    }

    /** User ids of everyone who played (active members of entries that kept their place). */
    public function playerIds(Tournament $t): Collection
    {
        return TournamentEntryMember::query()
            ->where('tournament_id', $t->id)
            ->where('is_active', true)
            ->whereHas('entry', fn ($q) => $q->where('registration_status', RegistrationStatus::Reserved->value))
            ->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->values();
    }

    /** @return list<array{user_id:int, name:string, username:string, avatar_url:?string, entry:string}> */
    public function candidates(Tournament $t): array
    {
        $members = TournamentEntryMember::query()
            ->where('tournament_id', $t->id)->where('is_active', true)
            ->whereHas('entry', fn ($q) => $q->where('registration_status', RegistrationStatus::Reserved->value))
            ->with(['user', 'entry:id,display_name,final_place'])
            ->get()
            ->filter(fn ($m) => $m->user?->isActive())
            ->unique('user_id');

        return $members
            ->sortBy(fn ($m) => [$m->entry->final_place ?? PHP_INT_MAX, mb_strtolower($m->user->publicName())])
            ->map(fn ($m) => [
                'user_id' => $m->user->id,
                'name' => $m->user->publicName(),
                'username' => $m->user->username,
                'avatar_url' => $m->user->avatarUrl(),
                'entry' => $m->entry->display_name,
            ])->values()->all();
    }

    public function voteOf(Tournament $t, User $voter): ?int
    {
        return MvpVote::where('tournament_id', $t->id)->where('voter_id', $voter->id)->value('candidate_id');
    }

    public function vote(Tournament $t, User $voter, int $candidateId): MvpVote
    {
        return DB::transaction(function () use ($t, $voter, $candidateId) {
            $t = Tournament::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if (! $this->isOpen($t)) {
                throw DomainRuleException::make('vote_closed', 'Voting for the player of the tournament is closed.', 409);
            }
            $players = $this->playerIds($t);
            if (! $players->contains($voter->id)) {
                throw DomainRuleException::make('not_a_player', 'Only players of this tournament can vote.', 403);
            }
            if ($candidateId === $voter->id) {
                throw DomainRuleException::make('self_vote', 'Vote for another player.', 422);
            }
            if (! $players->contains($candidateId) || ! User::find($candidateId)?->isActive()) {
                throw DomainRuleException::make('not_a_candidate', 'Choose a player from this tournament.', 422);
            }

            return MvpVote::updateOrCreate(['tournament_id' => $t->id, 'voter_id' => $voter->id], ['candidate_id' => $candidateId]);
        });
    }

    /** Called when final placements are confirmed: invite everyone who played to vote. */
    public function opened(Tournament $t): void
    {
        $this->notifier->send($this->playerIds($t)->all(), 'mvp_vote_open', ['tournament' => $t->name, 'hours' => self::VOTE_HOURS], ['tournament', $t->slug], "mvp_open:{$t->id}");
    }

    /** Close the vote once its time is up and record the winner. Safe to call many times. */
    public function decide(Tournament $t): ?User
    {
        if ($t->mvp_decided_at || ! $t->placements_finalized_at || now()->lt($this->closesAt($t))) {
            return $t->mvp_user_id ? User::find($t->mvp_user_id) : null;
        }

        return DB::transaction(function () use ($t) {
            $t = Tournament::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if ($t->mvp_decided_at) {
                return $t->mvp_user_id ? User::find($t->mvp_user_id) : null;
            }
            $players = $this->playerIds($t);
            $places = TournamentEntryMember::where('tournament_entry_members.tournament_id', $t->id)->where('tournament_entry_members.is_active', true)
                ->join('tournament_entries', 'tournament_entries.id', '=', 'tournament_entry_members.tournament_entry_id')
                ->pluck('tournament_entries.final_place', 'tournament_entry_members.user_id');
            $tally = MvpVote::where('tournament_id', $t->id)
                ->whereIn('voter_id', $players)->whereIn('candidate_id', $players)
                ->selectRaw('candidate_id, COUNT(*) as votes, MAX(updated_at) as last_vote')
                ->groupBy('candidate_id')->get()
                ->filter(fn ($r) => User::find($r->candidate_id)?->isActive())
                ->sort(fn ($a, $b) => [-(int) $a->votes, $places[$a->candidate_id] ?? PHP_INT_MAX, (string) $a->last_vote]
                    <=> [-(int) $b->votes, $places[$b->candidate_id] ?? PHP_INT_MAX, (string) $b->last_vote]);
            $top = $tally->first();

            $t->forceFill([
                'mvp_user_id' => $top?->candidate_id,
                'mvp_votes' => $top ? (int) $top->votes : null,
                'mvp_decided_at' => now(),
            ])->save();
            Audit::record('tournament.mvp_decided', $t, new: ['user_id' => $top?->candidate_id, 'votes' => $top ? (int) $top->votes : 0, 'voters' => $tally->sum('votes')]);

            if (! $top) {
                return null;
            }
            $winner = User::find($top->candidate_id);
            $this->giveBadge($winner, $t);
            $this->notifier->send($winner, 'mvp_won', ['tournament' => $t->name, 'votes' => (int) $top->votes], ['tournament', $t->slug], "mvp_won:{$t->id}");
            $this->notifier->send($players->reject(fn ($id) => $id === $winner->id)->all(), 'mvp_announced', ['tournament' => $t->name, 'player' => $winner->publicName()], ['tournament', $t->slug], "mvp_announced:{$t->id}");

            return $winner;
        });
    }

    /** Decide every vote whose time is up (scheduler). */
    public function decideDue(): int
    {
        $count = 0;
        Tournament::query()
            ->where('status', TournamentStatus::Completed->value)
            ->whereNull('mvp_decided_at')
            ->whereNotNull('placements_finalized_at')
            ->where('placements_finalized_at', '<=', now()->subHours(self::VOTE_HOURS))
            ->each(function (Tournament $t) use (&$count) {
                $this->decide($t);
                $count++;
            });

        return $count;
    }

    /** Tournaments this player was voted best in (newest first). */
    public function awardsFor(User $user): array
    {
        return Tournament::where('mvp_user_id', $user->id)->whereNotNull('mvp_decided_at')
            ->where('status', TournamentStatus::Completed->value)
            ->orderByDesc('mvp_decided_at')->limit(20)
            ->get(['id', 'slug', 'name', 'mvp_votes', 'mvp_decided_at'])
            ->map(fn (Tournament $t) => ['slug' => $t->slug, 'name' => $t->name, 'votes' => (int) $t->mvp_votes, 'decided_at' => $t->mvp_decided_at->toIso8601String()])
            ->all();
    }

    private function giveBadge(User $winner, Tournament $t): void
    {
        $badge = Achievement::firstOrCreate(['key' => self::BADGE_KEY], self::BADGE);
        if ($badge->status !== 'active') {
            return;
        }
        $row = UserAchievement::where('user_id', $winner->id)->where('achievement_id', $badge->id)->first();
        if ($row && ! $row->revoked_at) {
            return;
        }
        $values = ['source' => 'vote', 'reason' => 'Voted player of the tournament', 'context' => ['tournament_id' => $t->id], 'awarded_at' => now(),
            'awarded_by_id' => null, 'revoked_at' => null, 'revoked_by_id' => null, 'revoke_reason' => null];
        $row ? $row->update($values) : UserAchievement::create($values + ['user_id' => $winner->id, 'achievement_id' => $badge->id]);
    }
}
