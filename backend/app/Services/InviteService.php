<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Invite links: every player gets a personal link (/join/{code}). A friend who signs up through
 * it is recorded as invited by that player, once, and the player is told. Nothing is awarded:
 * this only shows who brought new players.
 */
class InviteService
{
    /** No 0/O, 1/I/L: easy to read aloud and type. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function codeFor(User $user): string
    {
        if ($user->invite_code) {
            return $user->invite_code;
        }

        return DB::transaction(function () use ($user) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $locked->invite_code) {
                do {
                    $code = collect(range(1, 8))->map(fn () => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)])->join('');
                } while (User::where('invite_code', $code)->exists());
                $locked->forceFill(['invite_code' => $code])->save();
            }
            $user->invite_code = $locked->invite_code;

            return $locked->invite_code;
        });
    }

    public function linkFor(User $user): string
    {
        return route('invite', $this->codeFor($user));
    }

    public function inviter(?string $code): ?User
    {
        $code = strtoupper(trim((string) $code));
        if (! preg_match('/^['.self::ALPHABET.']{8}$/', $code)) {
            return null;
        }

        return User::where('invite_code', $code)->where('status', UserStatus::Active->value)->first();
    }

    /** Record who invited a new player (first link wins; never yourself). */
    public function credit(User $newPlayer, ?string $code): ?User
    {
        $inviter = $this->inviter($code);
        if (! $inviter || $inviter->is($newPlayer) || $newPlayer->invited_by_id) {
            return null;
        }

        $newPlayer->forceFill(['invited_by_id' => $inviter->id])->save();
        Audit::record('invite.joined', $newPlayer, new: ['invited_by_id' => $inviter->id], actorId: $newPlayer->id);
        app(Notifier::class)->send($inviter, 'friend_joined', ['name' => $newPlayer->publicName()], ['player', $newPlayer->username], "friend_joined:{$newPlayer->id}");

        return $inviter;
    }

    /** Friends who joined with this player's link, newest first. */
    public function friends(User $user, int $limit = 50): Collection
    {
        return User::where('invited_by_id', $user->id)->where('status', UserStatus::Active->value)
            ->latest('id')->limit($limit)->get();
    }
}
