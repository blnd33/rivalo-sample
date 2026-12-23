<?php

namespace App\Services;

use App\Enums\TeamStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Follow;
use App\Models\Team;
use App\Models\TournamentEntry;
use App\Models\TournamentEntryMember;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Audit;
use Illuminate\Support\Collection;

/**
 * Following players and teams, and the messages followers get: when someone they follow joins
 * a tournament, has a match starting soon, or wins a match.
 *
 * Privacy: a player who hides their tournament history is never announced to followers, and
 * nobody hears about a player who blocked them. Followers never learn who else follows.
 */
class FollowService
{
    public const MAX_FOLLOWS = 500;

    public function __construct(private readonly Notifier $notifier) {}

    public function follow(User $follower, User|Team $target): Follow
    {
        [$type, $id] = $this->key($target);
        if ($target instanceof User && ($target->is($follower) || ! $target->isActive())) {
            throw DomainRuleException::make('cannot_follow', 'You can’t follow this player.', 422);
        }
        if ($target instanceof Team && $target->status !== TeamStatus::Active) {
            throw DomainRuleException::make('cannot_follow', 'This team can’t be followed.', 422);
        }
        $existing = Follow::where(['follower_id' => $follower->id, 'followable_type' => $type, 'followable_id' => $id])->first();
        if ($existing) {
            return $existing;
        }
        if (Follow::where('follower_id', $follower->id)->count() >= self::MAX_FOLLOWS) {
            throw DomainRuleException::make('follow_limit', 'You can follow up to :max players and teams.', 422, ['max' => self::MAX_FOLLOWS]);
        }

        $follow = Follow::create(['follower_id' => $follower->id, 'followable_type' => $type, 'followable_id' => $id]);
        Audit::record('follow.created', $follower, new: ['type' => $type, 'id' => $id], actorId: $follower->id);

        return $follow;
    }

    public function unfollow(User $follower, User|Team $target): void
    {
        [$type, $id] = $this->key($target);
        Follow::where(['follower_id' => $follower->id, 'followable_type' => $type, 'followable_id' => $id])->delete();
    }

    public function isFollowing(?User $follower, User|Team $target): bool
    {
        if (! $follower) {
            return false;
        }
        [$type, $id] = $this->key($target);

        return Follow::where(['follower_id' => $follower->id, 'followable_type' => $type, 'followable_id' => $id])->exists();
    }

    public function followerCount(User|Team $target): int
    {
        [$type, $id] = $this->key($target);

        return Follow::where(['followable_type' => $type, 'followable_id' => $id])->count();
    }

    /** What a player follows, for their "Following" page. @return array{players: Collection, teams: Collection} */
    public function following(User $user): array
    {
        $rows = Follow::where('follower_id', $user->id)->latest('id')->get();

        return [
            'players' => User::whereIn('id', $rows->where('followable_type', 'user')->pluck('followable_id'))
                ->where('status', 'active')->orderBy('username')->get(),
            'teams' => Team::whereIn('id', $rows->where('followable_type', 'team')->pluck('followable_id'))
                ->where('status', TeamStatus::Active->value)->with('sport')->orderBy('name')->get(),
        ];
    }

    // ---------------------------------------------------------------- Messages to followers

    /** Someone followed (or a followed team) registered for a tournament. */
    public function joined(TournamentEntry $entry): void
    {
        $entry->loadMissing(['tournament', 'team']);
        $this->tell($entry, 'follow_joined', ['tournament' => $entry->tournament->name],
            ['tournament', $entry->tournament->slug], "follow_joined:{$entry->id}");
    }

    /** A followed player's or team's match starts soon (sent with the match reminders). */
    public function matchSoon(TournamentMatch $match): void
    {
        $match->loadMissing(['participants.entry.team', 'tournament']);
        $time = $match->scheduled_at?->copy()->timezone($match->tournament->timezone ?: config('app.timezone'))->format('H:i');
        foreach ($match->participants as $p) {
            $other = $match->participants->first(fn ($o) => $o->slot !== $p->slot);
            if (! $p->entry || ! $other?->entry) {
                continue;
            }
            $this->tell($p->entry, 'follow_match', [
                'opponent' => $other->entry->display_name,
                'tournament' => $match->tournament->name,
                'time' => $time,
            ], ['match', $match->id], "follow_match:{$match->id}", exclude: $this->memberIds($match->participants->pluck('tournament_entry_id')));
        }
    }

    /** A followed player or team won a match (approved result). */
    public function matchWon(TournamentMatch $match, string $score): void
    {
        if (! $match->winner_entry_id || $match->is_draw) {
            return;
        }
        $match->loadMissing(['participants.entry.team', 'tournament']);
        $winner = $match->participants->firstWhere('tournament_entry_id', $match->winner_entry_id)?->entry;
        $loser = $match->participants->first(fn ($p) => $p->tournament_entry_id !== $match->winner_entry_id)?->entry;
        if (! $winner) {
            return;
        }
        $this->tell($winner, 'follow_won', [
            'opponent' => $loser?->display_name ?? '?',
            'tournament' => $match->tournament->name,
            'score' => $score,
        ], ['match', $match->id], "follow_won:{$match->id}", exclude: $this->memberIds($match->participants->pluck('tournament_entry_id')));
    }

    /**
     * Send one message per follower of the entry's team or its players. The message names the
     * team when the follower follows it, otherwise the player they follow.
     */
    private function tell(TournamentEntry $entry, string $type, array $params, array $link, string $dedupe, ?Collection $exclude = null): void
    {
        $members = TournamentEntryMember::where('tournament_entry_id', $entry->id)->where('is_active', true)->with('user')->get()
            ->filter(fn ($m) => $m->user?->isActive() && $m->user->privacySetting('show_tournament_history'));
        $exclude = ($exclude ?? collect())->merge($members->pluck('user_id'))->merge(
            TournamentEntryMember::where('tournament_entry_id', $entry->id)->pluck('user_id')
        );

        // follower id => name to show
        $names = [];
        foreach ($members as $m) {
            $followers = Follow::where(['followable_type' => 'user', 'followable_id' => $m->user_id])->pluck('follower_id');
            $blockedBy = UserBlock::where('blocker_id', $m->user_id)->whereIn('blocked_id', $followers)->pluck('blocked_id');
            foreach ($followers->diff($blockedBy) as $f) {
                $names[$f] ??= $m->user->publicName();
            }
        }
        if ($entry->team_id && $entry->team) {
            foreach (Follow::where(['followable_type' => 'team', 'followable_id' => $entry->team_id])->pluck('follower_id') as $f) {
                $names[$f] = $entry->team->name; // the team they follow comes first
            }
        }

        foreach (collect($names)->except($exclude->all())->groupBy(fn ($name) => $name, preserveKeys: true) as $name => $group) {
            $this->notifier->send($group->keys()->all(), $type, ['name' => $name] + $params, $link, $dedupe);
        }
    }

    private function memberIds(Collection $entryIds): Collection
    {
        return TournamentEntryMember::whereIn('tournament_entry_id', $entryIds->filter())->pluck('user_id');
    }

    /** @return array{0: string, 1: int} */
    private function key(User|Team $target): array
    {
        return [$target instanceof Team ? 'team' : 'user', $target->id];
    }
}
