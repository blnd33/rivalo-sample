<?php

namespace App\Services;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainRuleException;
use App\Jobs\SendAnnouncement;
use App\Models\Announcement;
use App\Models\Tournament;
use App\Models\TournamentEntryMember;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Announcements written by staff and delivered to inboxes (and phones, per preference).
 * Audiences: everyone, players following a discipline, or a tournament's entrants. An optional
 * language limits delivery to users of that app language.
 */
class AnnouncementService
{
    public function recipients(Announcement $a): Builder
    {
        return User::query()
            ->whereIn('status', [UserStatus::Active->value, UserStatus::PendingDeletion->value])
            ->when($a->locale, fn ($q) => $q->where('locale', $a->locale))
            ->when($a->audience === AnnouncementAudience::Discipline, fn ($q) => $q->whereHas('disciplines', fn ($d) => $d->where('disciplines.id', $a->audience_ref)))
            ->when($a->audience === AnnouncementAudience::TournamentEntrants, fn ($q) => $q->whereIn('id', TournamentEntryMember::query()
                ->where('tournament_id', $a->audience_ref)
                ->where('is_active', true)
                ->whereHas('entry', fn ($e) => $e->whereIn('registration_status', RegistrationStatus::activeValues()))
                ->select('user_id')));
    }

    /**
     * Event-day message from tournament staff to everyone registered in one tournament, e.g.
     * "Court 3 is delayed 20 minutes". Organizers and referees of the tournament may send it, as
     * may staff who send announcements. Optionally it also shows on the tournament page and the
     * venue screen (TournamentResource "updates").
     */
    public function sendToTournament(Tournament $tournament, User $staff, string $body, bool $showOnEvent = true, bool $push = true): Announcement
    {
        if (! self::canMessage($staff, $tournament)) {
            throw DomainRuleException::make('forbidden', 'Only this tournament’s organizers and referees can message its players.', 403);
        }
        if (! $tournament->status->isPublic()) {
            throw DomainRuleException::make('tournament_not_public', 'Publish the tournament before messaging its players.', 409);
        }
        $body = trim(preg_replace('/\s+/u', ' ', $body));
        if (mb_strlen($body) < 3 || mb_strlen($body) > self::EVENT_MESSAGE_MAX) {
            throw DomainRuleException::make('invalid_message', 'Write a message of 3 to :max characters.', 422, ['max' => self::EVENT_MESSAGE_MAX]);
        }

        return DB::transaction(function () use ($tournament, $staff, $body, $showOnEvent, $push) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->first();
            // A double tap sends once.
            $twin = Announcement::where('audience', AnnouncementAudience::TournamentEntrants->value)->where('audience_ref', $tournament->id)
                ->where('body', $body)->where('created_at', '>=', now()->subMinutes(2))->first();
            if ($twin) {
                return $twin;
            }
            $a = Announcement::create([
                'title' => $tournament->name,
                'body' => $body,
                'category' => 'venue_changes',
                'audience' => AnnouncementAudience::TournamentEntrants,
                'audience_ref' => $tournament->id,
                'link_kind' => 'tournament',
                'link_ref' => $tournament->slug,
                'send_push' => $push,
                'show_on_event' => $showOnEvent,
                'status' => AnnouncementStatus::Sending,
                'created_by_id' => $staff->id,
                'sent_by_id' => $staff->id,
                'sent_at' => now(),
            ]);
            Audit::record('announcement.sent', $a, new: ['audience' => 'tournament_entrants', 'tournament_id' => $tournament->id, 'shown_on_event' => $showOnEvent, 'recipients' => $this->recipients($a)->count()], actorId: $staff->id);
            DB::afterCommit(fn () => SendAnnouncement::dispatch($a->id));

            return $a;
        });
    }

    public const EVENT_MESSAGE_MAX = 280;

    public static function canMessage(User $staff, Tournament $tournament): bool
    {
        return $staff->can('announcements.send') || $staff->can('manageFixtures', $tournament) || $staff->can('reviewResults', $tournament);
    }

    /** Messages shown on the tournament page and venue screen: the last 3, sent in the last 2 days. */
    public static function eventUpdates(Tournament $tournament): array
    {
        return Announcement::query()
            ->where('audience', AnnouncementAudience::TournamentEntrants->value)
            ->where('audience_ref', $tournament->id)
            ->where('show_on_event', true)
            ->whereIn('status', [AnnouncementStatus::Sending->value, AnnouncementStatus::Sent->value])
            ->where('created_at', '>=', now()->subDays(2))
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn (Announcement $a) => ['id' => $a->id, 'body' => $a->body, 'sent_at' => ($a->sent_at ?? $a->created_at)->toIso8601String()])
            ->all();
    }

    public function sendNow(Announcement $a, User $staff): Announcement
    {
        $this->assertCan($staff);

        return DB::transaction(function () use ($a, $staff) {
            $a = Announcement::whereKey($a->id)->lockForUpdate()->firstOrFail();
            $this->assertSendable($a);
            $a->update(['status' => AnnouncementStatus::Sending, 'sent_by_id' => $staff->id]);
            Audit::record('announcement.sent', $a, new: ['audience' => $a->audience->value, 'recipients' => $this->recipients($a)->count()], actorId: $staff->id);
            SendAnnouncement::dispatch($a->id);

            return $a;
        });
    }

    public function schedule(Announcement $a, User $staff, Carbon $at): Announcement
    {
        $this->assertCan($staff);
        if ($at->isPast()) {
            throw DomainRuleException::make('time_in_past', 'Choose a time in the future.', 422);
        }
        $this->assertSendable($a);
        $a->update(['status' => AnnouncementStatus::Scheduled, 'send_at' => $at, 'sent_by_id' => $staff->id]);
        Audit::record('announcement.scheduled', $a, new: ['send_at' => $at->toIso8601String()], actorId: $staff->id);

        return $a;
    }

    public function cancel(Announcement $a, User $staff): Announcement
    {
        $this->assertCan($staff);
        if ($a->status !== AnnouncementStatus::Scheduled) {
            throw DomainRuleException::make('not_scheduled', 'Only a scheduled announcement can be cancelled.', 409);
        }
        $a->update(['status' => AnnouncementStatus::Draft, 'send_at' => null]);
        Audit::record('announcement.unscheduled', $a, actorId: $staff->id);

        return $a;
    }

    /** Called by the scheduler: send every announcement whose time has come. */
    public function dispatchDue(): int
    {
        $count = 0;
        foreach (Announcement::where('status', AnnouncementStatus::Scheduled->value)->where('send_at', '<=', now())->get() as $a) {
            $claimed = Announcement::whereKey($a->id)->where('status', AnnouncementStatus::Scheduled->value)->update(['status' => AnnouncementStatus::Sending->value]);
            if ($claimed) {
                SendAnnouncement::dispatch($a->id);
                $count++;
            }
        }

        return $count;
    }

    /** Deliver to every recipient (runs in the queued job). */
    public function deliver(Announcement $a): int
    {
        $notifier = app(Notifier::class);
        $written = 0;
        $this->recipients($a)->select('id')->chunkById(500, function ($users) use ($a, $notifier, &$written) {
            $written += $notifier->deliver($users->pluck('id')->all(), 'announcement', [], $a->link_kind ? [$a->link_kind, $a->link_ref] : ['announcement', $a->id], "announcement:{$a->id}", [
                'title' => $a->title,
                'body' => $a->body,
                'category' => $a->category,
                'announcement_id' => $a->id,
                'push' => $a->send_push,
            ]);
        });
        $a->update(['status' => AnnouncementStatus::Sent, 'sent_at' => now(), 'recipients_count' => $a->recipients_count + $written]);

        return $written;
    }

    private function assertSendable(Announcement $a): void
    {
        if (! in_array($a->status, [AnnouncementStatus::Draft, AnnouncementStatus::Scheduled], true)) {
            throw DomainRuleException::make('already_sent', 'This announcement was already sent.', 409);
        }
        if (in_array($a->audience, [AnnouncementAudience::Discipline, AnnouncementAudience::TournamentEntrants], true) && ! $a->audience_ref) {
            throw DomainRuleException::make('audience_required', 'Choose who should receive this announcement.', 422);
        }
        if (! in_array($a->category, Notifier::ANNOUNCEMENT_CATEGORIES, true)) {
            throw DomainRuleException::make('invalid_category', 'Choose a valid category.', 422);
        }
    }

    private function assertCan(User $staff): void
    {
        if (! $staff->can('announcements.send')) {
            throw DomainRuleException::make('forbidden', 'Only staff who send announcements can do this.', 403);
        }
    }
}
