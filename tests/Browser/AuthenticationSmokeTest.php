<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

class AuthenticationSmokeTest extends DuskTestCase
{
    use DatabaseMigrations;

    public static function publicRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('publicRoles')]
    public function test_public_user_can_register_access_authenticated_page_and_logout(string $role): void
    {
        $email = $role.'@example.test';

        $this->browse(function (Browser $browser) use ($role, $email) {
            $browser->resize(1440, 1000)->visit('/register')
                ->assertSee('Daftar akun SANTAP')
                ->assertMissing('option[value="admin"]')
                ->type('name', 'Pengguna '.$role)
                ->type('email', $email)
                ->select('role', $role)
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->click('@register-submit')
                ->waitForLocation('/dashboard')
                ->assertSeeIn('@authenticated-heading', 'Anda berhasil masuk')
                ->click('@account-menu-toggle')->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@logout')
                ->waitForLocation('/login')
                ->visit('/dashboard')
                ->waitForLocation('/login');
        });

        $this->assertDatabaseHas('users', ['email' => $email, 'role' => $role]);
    }

    public function test_existing_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'login@example.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->resize(1440, 1000)->visit('/login')
                ->type('email', $user->email)
                ->type('password', 'password')
                ->assertInputValue('email', $user->email)
                ->assertInputValue('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->assertSeeIn('@authenticated-heading', 'Anda berhasil masuk')
                ->click('@account-menu-toggle')->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@logout')
                ->waitForLocation('/login')
                ->visit('/dashboard')->waitForLocation('/login');
        });
    }

    public function test_mobile_navigation_and_form_layout_work_without_horizontal_overflow(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(390, 844)->visit('/register')
                ->assertVisible('@navbar-toggle')->click('@navbar-toggle')
                ->waitFor('#account-navigation.show')
                ->assertVisible('#account-navigation .btn-primary');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            $browser->screenshot('foundation-register-mobile')
                ->resize(1440, 1000)->visit('/login')->screenshot('foundation-login-desktop');
        });
    }
}
