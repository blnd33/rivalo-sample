<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Pages for email links (verification, password reset), shown in the player website.
 */
class AccountLinkController extends Controller
{
    public function verifyEmail(Request $request, int $id, string $hash): View
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'This verification link is not valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return view('site.auth.message', [
            'title' => __('Email verified'),
            'message' => __('Your email address is confirmed. You can now join teams and register for tournaments.'),
            'status' => 'success',
            'action' => ['label' => __('Continue'), 'url' => route('home')],
        ]);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('site.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): View
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            ['email' => mb_strtolower($data['email'])] + $data,
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
                Audit::record('account.password_reset', $user, actorId: $user->id);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return view('site.auth.reset-password', [
                'token' => $data['token'],
                'email' => $data['email'],
            ])->withErrors(['email' => __($status)]);
        }

        return view('site.auth.message', [
            'title' => __('Password updated'),
            'message' => __('Your password has been changed and all devices were signed out. Sign in again with your new password.'),
            'status' => 'success',
            'action' => ['label' => __('Sign in'), 'url' => route('login')],
        ]);
    }
}
