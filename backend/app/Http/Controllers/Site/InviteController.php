<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/** Invite links: /join/{code} for friends, and the player's own "Invite friends" page. */
class InviteController extends Controller
{
    public const COOKIE = 'rivalo_invite';

    public function __construct(private readonly InviteService $invites) {}

    /** A friend opened an invite link: remember it for 30 days and go to sign-up. */
    public function join(Request $request, string $code): RedirectResponse
    {
        $inviter = $this->invites->inviter($code);
        if (! $inviter) {
            return redirect()->route('home');
        }
        if ($request->user('player')) {
            return redirect()->route('profile.show', $inviter->username);
        }
        $request->session()->put('invite_code', $inviter->invite_code);
        Cookie::queue(self::COOKIE, $inviter->invite_code, 60 * 24 * 30);

        return redirect()->route('register');
    }

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('site.me.invite', [
            'link' => $this->invites->linkFor($user),
            'friends' => $this->invites->friends($user),
            'count' => $user->newQuery()->where('invited_by_id', $user->id)->count(),
        ]);
    }

    /** The code saved by /join/{code}, from the session or the cookie. */
    public static function pendingCode(Request $request): ?string
    {
        return $request->session()->get('invite_code') ?: $request->cookie(self::COOKIE);
    }
}
