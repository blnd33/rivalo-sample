<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

/**
 * Admin sign-in with a username or an email address, like the website's sign-in.
 */
class AdminLogin extends Login
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Username or email')
            ->required()
            ->maxLength(255)
            ->autocomplete('username')
            ->autofocus();
    }

    /** @return array<string, mixed> */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim((string) $data['email']);

        return [
            str_contains($login, '@') ? 'email' : 'username' => $login,
            'password' => $data['password'],
        ];
    }
}
