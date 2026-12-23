<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\RegistrationStatus;
use App\Enums\RegistrationType;
use App\Enums\TeamRole;
use App\Exceptions\DomainRuleException;
use App\Models\PartnerReply;
use App\Models\PartnerRequest;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Find a partner for a pair tournament.
 *
 * A player posts "Need a partner"; others reply. When the poster accepts a reply, the two become
 * a two-player team and are registered together in one step (RegistrationService applies every
 * registration rule: open window, capacity and waitlist, conflicts). The reply is the partner's
 * consent to join, so no separate team invitation is needed. Posts close by themselves once the
 * poster is registered.
 */
class PartnerService
{
    public const NOTE_MAX = 200;

    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly TeamService $teams,
        private readonly Notifier $notifier,
    ) {}

    public function post(Tournament $tournament, User $user, ?string $note): PartnerRequest
    {
        $this->assertPlayer($user);
        $this->assertOpenForPartners($tournament);
        $this->assertNotRegistered($tournament, $user, 'You are already registered for this tournament.');

        return DB::transaction(function () use ($tournament, $user, $note) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->first();
            if (PartnerRequest::where(['tournament_id' => $tournament->id, 'user_id' => $user->id, 'status' => 'open'])->exists()) {
                throw DomainRuleException::make('already_posted', 'You already have a post for this tournament.', 409);
            }
            $request = PartnerRequest::create([
                'tournament_id' => $tournament->id,
                'user_id' => $user->id,
                'note' => $this->clean($note),
            ]);
            Audit::record('partner.posted', $tournament, new: ['request_id' => $request->id], actorId: $user->id);

            return $request;
        });
    }

    public function close(PartnerRequest $request, User $user): void
    {
        if ($request->user_id !== $user->id) {
            throw DomainRuleException::make('not_yours', 'This post belongs to another player.', 403);
        }
        DB::transaction(function () use ($request) {
            $request = PartnerRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->isOpen()) {
                $request->update(['status' => 'closed', 'closed_at' => now()]);
                PartnerReply::where('partner_request_id', $request->id)->where('status', 'pending')->update(['status' => 'declined']);
            }
        });
    }

    public function reply(PartnerRequest $request, User $user, ?string $message): PartnerReply
    {
        $this->assertPlayer($user);
        $request->loadMissing('tournament');
        if ($request->user_id === $user->id) {
            throw DomainRuleException::make('own_post', 'This is your own post.', 422);
        }
        if (! $request->isOpen()) {
            throw DomainRuleException::make('post_closed', 'This player has already found a partner.', 409);
        }
        $this->assertOpenForPartners($request->tournament);
        $this->assertNotRegistered($request->tournament, $user, 'You are already registered for this tournament.');
        if ($this->blockedBetween($request->user_id, $user->id)) {
            throw DomainRuleException::make('cannot_reply', 'You can’t reply to this post.', 403);
        }

        return DB::transaction(function () use ($request, $user, $message) {
            $reply = PartnerReply::where(['partner_request_id' => $request->id, 'user_id' => $user->id])->lockForUpdate()->first();
            if ($reply && $reply->status === 'declined') {
                throw DomainRuleException::make('reply_declined', 'This player chose another partner.', 409);
            }
            $reply ??= new PartnerReply(['partner_request_id' => $request->id, 'user_id' => $user->id]);
            $reply->fill(['message' => $this->clean($message), 'status' => 'pending'])->save();

            $this->notifier->send([$request->user_id], 'partner_reply', [
                'name' => $user->publicName(),
                'tournament' => $request->tournament->name,
            ], ['tournament', $request->tournament->slug], "partner_reply:{$reply->id}");

            return $reply;
        });
    }

    public function withdrawReply(PartnerRequest $request, User $user): void
    {
        PartnerReply::where(['partner_request_id' => $request->id, 'user_id' => $user->id, 'status' => 'pending'])
            ->update(['status' => 'withdrawn']);
    }

    public function decline(PartnerReply $reply, User $poster): void
    {
        $reply->loadMissing('request');
        if ($reply->request->user_id !== $poster->id) {
            throw DomainRuleException::make('not_yours', 'This post belongs to another player.', 403);
        }
        if ($reply->status === 'pending') {
            $reply->update(['status' => 'declined']);
        }
    }

    /** The poster picks a reply: make the pair team and register it. */
    public function accept(PartnerReply $reply, User $poster): TournamentEntry
    {
        $reply->loadMissing('request.tournament.sport');
        $request = $reply->request;
        $tournament = $request->tournament;
        if ($request->user_id !== $poster->id) {
            throw DomainRuleException::make('not_yours', 'This post belongs to another player.', 403);
        }
        $this->assertPlayer($poster);

        return DB::transaction(function () use ($reply, $request, $tournament, $poster) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->first();
            $request = PartnerRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $reply = PartnerReply::whereKey($reply->id)->lockForUpdate()->firstOrFail();
            if (! $request->isOpen()) {
                throw DomainRuleException::make('post_closed', 'This post is closed.', 409);
            }
            if ($reply->status !== 'pending') {
                throw DomainRuleException::make('reply_not_pending', 'This player withdrew their reply.', 409);
            }
            $partner = User::findOrFail($reply->user_id);
            if (! $partner->isActive()) {
                throw DomainRuleException::make('member_inactive', ':username cannot be registered.', 422, ['username' => $partner->username]);
            }
            $this->assertOpenForPartners($tournament);
            $this->assertNotRegistered($tournament, $poster, 'You are already registered for this tournament.');
            $this->assertNotRegistered($tournament, $partner, ':name has already registered with someone else.', ['name' => $partner->publicName()]);

            $team = $this->teams->create($poster, $tournament->sport, $this->teamName($tournament, $poster, $partner));
            TeamMembership::create([
                'team_id' => $team->id,
                'user_id' => $partner->id,
                'role' => TeamRole::Member,
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
            ]);
            Audit::record('team.member_joined', $team, new: ['user_id' => $partner->id, 'via' => 'partner_post', 'reply_id' => $reply->id], actorId: $partner->id);

            $entry = $this->registrations->register($tournament, $poster, $team, [$poster->id, $partner->id]);

            $request->update(['status' => 'matched', 'partner_id' => $partner->id, 'tournament_entry_id' => $entry->id, 'closed_at' => now()]);
            $reply->update(['status' => 'accepted']);
            PartnerReply::where('partner_request_id', $request->id)->whereKeyNot($reply->id)->where('status', 'pending')->update(['status' => 'declined']);
            // Both are registered now: close the partner's own post and any other replies they sent here.
            $this->closeFor($tournament, [$poster->id, $partner->id], except: $request->id);

            Audit::record('partner.matched', $tournament, new: ['request_id' => $request->id, 'partner_id' => $partner->id, 'entry_id' => $entry->id], actorId: $poster->id);
            $this->notifier->send($partner, 'partner_matched', [
                'name' => $poster->publicName(),
                'tournament' => $tournament->name,
            ], ['tournament', $tournament->slug], "partner_matched:{$request->id}");

            return $entry;
        });
    }

    /**
     * What the tournament page shows: open posts (without players who have registered since,
     * or players either side has blocked), the viewer's own post with its replies, and their replies.
     *
     * @return array<string, mixed>|null null when the tournament is not looking for partners
     */
    public function board(Tournament $tournament, ?User $viewer): ?array
    {
        if ($tournament->registration_type !== RegistrationType::Pair || ! $tournament->isRegistrationWindowOpen()) {
            return null;
        }
        $registered = $this->registeredUserIds($tournament);
        $hidden = $viewer ? UserBlock::where('blocker_id', $viewer->id)->pluck('blocked_id')
            ->merge(UserBlock::where('blocked_id', $viewer->id)->pluck('blocker_id')) : collect();

        $open = PartnerRequest::where(['tournament_id' => $tournament->id, 'status' => 'open'])
            ->whereNotIn('user_id', $registered->merge($hidden)->all())
            ->with('user')->latest('id')->limit(50)->get()
            ->filter(fn ($r) => $r->user?->isActive());

        $myReplies = $viewer ? PartnerReply::where('user_id', $viewer->id)->whereIn('partner_request_id', $open->pluck('id'))->pluck('status', 'partner_request_id') : collect();
        $mine = $viewer ? $open->firstWhere('user_id', $viewer->id) : null;
        $person = fn (User $u) => ['id' => $u->id, 'name' => $u->publicName(), 'username' => $u->username, 'avatar_url' => $u->avatarUrl()];

        return [
            'requests' => $open->reject(fn ($r) => $viewer && $r->user_id === $viewer->id)->map(fn ($r) => [
                'id' => $r->id,
                'note' => $r->note,
                'posted_at' => $r->created_at?->toIso8601String(),
                'player' => $person($r->user),
                'my_reply' => $myReplies[$r->id] ?? null,
            ])->values()->all(),
            'mine' => $mine ? [
                'id' => $mine->id,
                'note' => $mine->note,
                'replies' => PartnerReply::where('partner_request_id', $mine->id)->where('status', 'pending')
                    ->whereNotIn('user_id', $registered->merge($hidden)->all())
                    ->with('user')->oldest('id')->get()
                    ->filter(fn ($rep) => $rep->user?->isActive())
                    ->map(fn ($rep) => ['id' => $rep->id, 'message' => $rep->message, 'player' => $person($rep->user)])->values()->all(),
            ] : null,
            'can_post' => $viewer !== null && $mine === null && ! $registered->contains($viewer->id),
            'registered' => $viewer !== null && $registered->contains($viewer->id),
        ];
    }

    private function teamName(Tournament $tournament, User $a, User $b): string
    {
        $base = mb_substr($a->publicName(), 0, 24).' & '.mb_substr($b->publicName(), 0, 24);
        $name = $base;
        for ($i = 2; Team::where('sport_id', $tournament->sport_id)->where('name_normalized', mb_strtolower($name))->exists(); $i++) {
            $name = $base.' '.$i;
        }

        return $name;
    }

    private function closeFor(Tournament $tournament, array $userIds, int $except): void
    {
        PartnerRequest::where('tournament_id', $tournament->id)->whereIn('user_id', $userIds)
            ->where('status', 'open')->whereKeyNot($except)->update(['status' => 'closed', 'closed_at' => now()]);
        PartnerReply::whereIn('user_id', $userIds)->where('status', 'pending')
            ->whereHas('request', fn ($q) => $q->where('tournament_id', $tournament->id))->update(['status' => 'withdrawn']);
    }

    private function registeredUserIds(Tournament $tournament)
    {
        return TournamentEntry::where('tournament_entries.tournament_id', $tournament->id)
            ->whereIn('tournament_entries.registration_status', RegistrationStatus::activeValues())
            ->join('tournament_entry_members', 'tournament_entry_members.tournament_entry_id', '=', 'tournament_entries.id')
            ->where('tournament_entry_members.is_active', true)
            ->pluck('tournament_entry_members.user_id');
    }

    private function assertNotRegistered(Tournament $tournament, User $user, string $message, array $params = []): void
    {
        if ($this->registeredUserIds($tournament)->contains($user->id)) {
            throw DomainRuleException::make('already_registered', $message, 409, $params);
        }
    }

    private function assertOpenForPartners(Tournament $tournament): void
    {
        if ($tournament->registration_type !== RegistrationType::Pair) {
            throw DomainRuleException::make('not_pairs', 'Partner posts are only for pair tournaments.', 422);
        }
        if (! $tournament->isRegistrationWindowOpen()) {
            throw DomainRuleException::make('registration_closed', 'Registration is not open for this tournament.', 409);
        }
    }

    private function assertPlayer(User $user): void
    {
        if (! $user->isActive()) {
            throw DomainRuleException::make('account_inactive', 'Your account cannot register for tournaments.', 403);
        }
        if (! $user->hasVerifiedEmail()) {
            throw DomainRuleException::make('email_unverified', 'Verify your email address before registering.', 403);
        }
    }

    private function blockedBetween(int $a, int $b): bool
    {
        return UserBlock::where(fn ($q) => $q->where(['blocker_id' => $a, 'blocked_id' => $b]))
            ->orWhere(fn ($q) => $q->where(['blocker_id' => $b, 'blocked_id' => $a]))->exists();
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $text));

        return $text === '' ? null : mb_substr($text, 0, self::NOTE_MAX);
    }
}
