<?php

namespace App\Http\Controllers\Site;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Account settings on the website: profile, photo, privacy, notifications, password and account
 * deletion. Same rules and services as the app's /api/v1/me routes; every action is on the
 * signed-in player only.
 */
class SettingsController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('site.me.settings', [
            'user' => $user,
            'privacy' => $user->resolvedPrivacy(),
            'notifications' => $user->resolvedNotificationPreferences(),
            'deletion' => $user->deletionRequests()->whereNull('cancelled_at')->whereNull('completed_at')->first(),
            'graceDays' => AccountService::DELETION_GRACE_DAYS,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['nullable', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            // Private; used only for event operations. No SMS verification (no provider confirmed).
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9 ()-]{6,32}$/'],
        ]);

        $request->user()->update(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data));

        return $this->back('profile', __('Profile saved.'));
    }

    public function uploadPhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
        ]);

        $this->accounts->updateAvatar($request->user(), $request->file('avatar'));

        return $this->back('profile', __('Photo updated.'));
    }

    public function removePhoto(Request $request): RedirectResponse
    {
        $this->accounts->removeAvatar($request->user());

        return $this->back('profile', __('Photo removed.'));
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['privacy' => $this->switches($request, User::DEFAULT_PRIVACY)]);

        return $this->back('privacy', __('Privacy saved.'));
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['notification_preferences' => $this->switches($request, User::DEFAULT_NOTIFICATION_PREFERENCES)]);

        return $this->back('notifications', __('Notification settings saved.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = $request->user();
        try {
            $this->accounts->changePassword($user, $data['current_password'], $data['password']);
        } catch (DomainRuleException $e) {
            return $this->refused('password', 'current_password', $e);
        }

        // Keep this browser signed in; AuthenticateSession signs out every other browser.
        Auth::guard('player')->login($user->fresh());
        $request->session()->regenerate();

        return $this->back('password', __('Password changed. Other devices were signed out.'));
    }

    public function requestDeletion(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'delete_password' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $deletion = $this->accounts->requestDeletion($request->user(), $data['delete_password'], $data['reason'] ?? null);
        } catch (DomainRuleException $e) {
            return $this->refused('deletion', $e->errorCode === 'invalid_password' ? 'delete_password' : 'deletion', $e, 'delete');
        }

        return $this->back('delete', __('Deletion scheduled for :date.', ['date' => $deletion->scheduled_for->translatedFormat('j F Y')]));
    }

    public function cancelDeletion(Request $request): RedirectResponse
    {
        try {
            $this->accounts->cancelDeletion($request->user());
        } catch (DomainRuleException $e) {
            return $this->refused('deletion', 'deletion', $e, 'delete');
        }

        return $this->back('delete', __('Deletion cancelled. Your account stays active.'));
    }

    /**
     * Checkbox forms: a switch that is not sent is off. Only known keys are kept.
     *
     * @param  array<string, bool>  $defaults
     * @return array<string, bool>
     */
    private function switches(Request $request, array $defaults): array
    {
        $on = (array) $request->input('on', []);

        return collect($defaults)->mapWithKeys(fn ($_, string $key) => [$key => in_array($key, $on, true)])->all();
    }

    private function refused(string $bag, string $field, DomainRuleException $e, ?string $section = null): RedirectResponse
    {
        return redirect()->to(route('me.settings').'#'.($section ?? $bag))->withInput(request()->only('reason'))->withErrors([$field => $e->getMessage()]);
    }

    private function back(string $section, string $message): RedirectResponse
    {
        return redirect()->to(route('me.settings').'#'.$section)->with('status', $message);
    }
}
