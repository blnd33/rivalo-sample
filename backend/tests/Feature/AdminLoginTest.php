<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Pages\Auth\AdminLogin;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    public function test_admins_sign_in_with_a_username_or_an_email(): void
    {
        $admin = $this->staff(RoleName::SuperAdmin, ['username' => 'admin', 'email' => 'boss@example.test', 'password' => 'admin123']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/login')->assertOk()->assertSee('Username or email');

        Livewire::test(AdminLogin::class)
            ->fillForm(['email' => 'admin', 'password' => 'wrong-one'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();

        Livewire::test(AdminLogin::class)
            ->fillForm(['email' => 'admin', 'password' => 'admin123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        Livewire::test(AdminLogin::class)
            ->fillForm(['email' => 'boss@example.test', 'password' => 'admin123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);
    }
}
