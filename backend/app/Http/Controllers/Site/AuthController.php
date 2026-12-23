<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\InviteService;
use App\Services\SignInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Player website sign-up, sign-in, sign-out and "forgot password". Uses the same rules as the
 * app (SignInService); the website keeps people signed in with a session instead of a token.
 */
class AuthController extends Controller
{
    public function __construct(private readonly SignInService $signIn, private readonly InviteService $invites) {}

    public function showSignIn(Request $request): View
    {
        $this->rememberReturnPath($request);

        return view('site.auth.sign-in');
    }

    public function signIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->signIn->check($data['login'], $data['password']);

        Auth::guard('player')->login($user, remember: $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showRegister(Request $request): View
    {
        $this->rememberReturnPath($request);

        return view('site.auth.register', ['inviter' => $this->invites->inviter(InviteController::pendingCode($request))]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate(SignInService::registrationRules());
        $data['locale'] = app()->getLocale();

        $user = $this->signIn->register($data);
        $this->invites->credit($user, InviteController::pendingCode($request));
        $request->session()->forget('invite_code');
        Cookie::queue(Cookie::forget(InviteController::COOKIE));

        Auth::guard('player')->login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('onboarding.sports');
    }

    public function signOut(Request $request): RedirectResponse
    {
        Auth::guard('player')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgotPassword(): View
    {
        return view('site.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        // Always the same answer, whether or not the account exists.
        Password::sendResetLink(['email' => mb_strtolower($data['email'])]);

        return back()->with('status', __('If an account exists for that email, a reset link has been sent.'));
    }

    /**
     * "?return=/tournaments/x" on the sign-in and sign-up links brings the player back to the page
     * they came from. Only paths on this site are accepted, so the link cannot send anyone elsewhere.
     */
    private function rememberReturnPath(Request $request): void
    {
        $path = $request->query('return');
        if (is_string($path) && preg_match('#^/(?![/\\\\])[^\s]*$#', $path) && strlen($path) <= 300) {
            $request->session()->put('url.intended', url($path));
        }
    }
}
