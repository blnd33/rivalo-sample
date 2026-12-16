<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Check your email" page and resending the verification link (the link itself: AccountLinkController). */
class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home')->with('status', __('Your email is verified.'));
        }

        return view('site.auth.verify-email', [
            'email' => $request->user()->email,
            // "I've verified my email" reloads this page with ?check=1.
            'stillPending' => $request->boolean('check'),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', __('Verification email sent.'));
    }
}
