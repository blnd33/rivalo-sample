<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Creating accounts and checking passwords, shared by the app's API (token per device) and the
 * player website (session). The caller decides how the person stays signed in.
 */
class SignInService
{
    /** Validation rules for a new account (the caller adds its own extra fields). */
    public static function registrationRules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_.]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'display_name' => ['nullable', 'string', 'max:60'],
            'locale' => ['nullable', Rule::in(User::SUPPORTED_LOCALES)],
        ];
    }

    /**
     * Creates a player account from validated data and sends the verification email.
     *
     * @param  array{username: string, email: string, password: string, display_name?: ?string, locale?: ?string}  $data
     */
    public function register(array $data): User
    {
        // Unique checks in the rules are case-sensitive in some databases; normalize and re-check.
        $username = mb_strtolower($data['username']);
        $email = mb_strtolower($data['email']);
        if (User::where('username', $username)->exists()) {
            throw ValidationException::withMessages(['username' => __('validation.unique', ['attribute' => 'username'])]);
        }
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        $user = User::create([
            'username' => $username,
            'email' => $email,
            'password' => $data['password'],
            'display_name' => $data['display_name'] ?? null,
            'locale' => $data['locale'] ?? 'en',
        ]);
        $user->assignRole('player');

        event(new Registered($user)); // Sends the verification email.

        return $user;
    }

    /**
     * Returns the account for a username or email and password, or throws a validation error on
     * the given field. Unknown accounts and wrong passwords get the same message and the same work
     * (one hash check), so neither the answer nor its timing reveals which accounts exist.
     */
    public function check(string $login, string $password, string $field = 'login'): User
    {
        $login = mb_strtolower(trim($login));
        $user = User::where(str_contains($login, '@') ? 'email' : 'username', $login)->first();

        $hash = $user?->password ?? Cache::rememberForever('auth:timing-dummy-hash', fn () => Hash::make(Str::random(40)));
        $valid = Hash::check($password, $hash);
        if (! $user || ! $valid) {
            throw ValidationException::withMessages([$field => __('auth.failed')]);
        }

        if (! self::canSignIn($user)) {
            throw ValidationException::withMessages([$field => __('This account is not available. Contact support if you think this is a mistake.')]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $user;
    }

    /** Suspended and deleted accounts can't sign in. Accounts pending deletion can (to cancel it). */
    public static function canSignIn(User $user): bool
    {
        return ! in_array($user->status, [UserStatus::Suspended, UserStatus::Deleted], true);
    }
}
