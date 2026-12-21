<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

class AuthenticationSmokeTest extends DuskTestCase
{
    use DatabaseMigrations;

    public static function publicRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('publicRoles')]
    #[Group('TC-F00-01')]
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
                ->assertSeeIn('@authenticated-heading', $role === 'vendor'
                    ? 'Pantau dan kelola seluruh pengajuan makanan Anda.'
                    : 'Anda berhasil masuk')
                ->click('@account-menu-toggle')->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@logout')
                ->waitForLocation('/login')
                ->visit('/dashboard')
                ->waitForLocation('/login');
        });

        $this->assertDatabaseHas('users', ['email' => $email, 'role' => $role]);
    }

    #[Group('TC-F00-02')]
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

    #[Group('TC-F00-01')]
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

    public static function invalidRegistrationInputs(): array
    {
        return [
            'admin role' => ['role', 'admin', 'role'],
            'unknown role' => ['role', 'owner', 'role'],
            'missing role' => ['role', '', 'role'],
            'invalid email' => ['email', 'not-an-email', 'email'],
            'empty name' => ['name', '', 'name'],
            'short password' => ['password', 'short', 'password'],
            'mismatched password' => ['password_confirmation', 'different-password', 'password'],
        ];
    }

    #[Group('TC-F00-03')]
    #[DataProvider('invalidRegistrationInputs')]
    public function test_tc_f00_03_invalid_registration_has_browser_feedback(string $field, string $value, string $invalidField): void
    {
        $this->browse(function (Browser $browser) use ($field, $value, $invalidField) {
            $browser->visit('/register')->type('name', 'Pengguna Valid')
                ->type('email', 'invalid-registration@example.test')->select('role', 'customer')
                ->type('password', 'password123')->type('password_confirmation', 'password123');
            // Simulate a tampered client, then submit the actual form to server validation.
            $browser->script('document.querySelector("form").noValidate = true;');
            if ($field === 'role') {
                $browser->script('document.querySelector("#role").add(new Option("Tampered role", '.json_encode($value).'));');
                $browser->select('role', $value);
            } else {
                $browser->clear($field);
                if ($value !== '') {
                    $browser->type($field, $value);
                    if ($field === 'password') {
                        $browser->type('password_confirmation', $value);
                    }
                }
            }
            $browser->click('@register-submit')->waitFor('#'.$invalidField.'.is-invalid')
                ->assertPathIs('/register')->assertVisible('@validation-errors')
                ->visit('/dashboard')->waitForLocation('/login');
        });
        $this->assertDatabaseCount('users', 0);
    }

    public static function invalidLoginInputs(): array
    {
        return [
            'wrong password' => ['login-invalid@example.test', 'wrong-password', 'email'],
            'missing email' => ['', 'password', 'email'],
            'invalid email' => ['invalid', 'password', 'email'],
            'missing password' => ['login-invalid@example.test', '', 'password'],
        ];
    }

    #[Group('TC-F00-03')]
    #[DataProvider('invalidLoginInputs')]
    public function test_tc_f00_03_invalid_login_is_rejected_in_browser(string $email, string $password, string $invalidField): void
    {
        User::factory()->create(['email' => 'login-invalid@example.test']);
        $this->browse(function (Browser $browser) use ($email, $password, $invalidField) {
            $browser->visit('/login');
            if ($email !== '') {
                $browser->type('email', $email);
            }
            if ($password !== '') {
                $browser->type('password', $password);
            }
            $browser->script('document.querySelector("form").noValidate = true;');
            $browser->click('@login-submit')->waitFor('#'.$invalidField.'.is-invalid')
                ->assertPathIs('/login')->assertVisible('@validation-errors')
                ->visit('/dashboard')->waitForLocation('/login');
        });
    }

    #[Group('TC-F00-03')]
    public function test_tc_f00_03_login_throttle_persists_between_browser_requests(): void
    {
        $this->assertSame('database', config('cache.default'), 'Browser throttling requires persistent cache in the isolated Dusk environment.');
        $user = User::factory()->create(['email' => 'throttle-browser@example.test']);
        $this->browse(function (Browser $browser) use ($user) {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $browser->visit('/login')->type('email', $user->email)->type('password', 'wrong-password')
                    ->click('@login-submit')->waitForText('Email atau kata sandi salah.')->assertPathIs('/login');
            }
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForText('Terlalu banyak percobaan.')->assertPathIs('/login')
                ->visit('/dashboard')->waitForLocation('/login');
        });
    }

    #[Group('TC-F00-03')]
    public function test_tc_f00_03_cross_origin_form_without_csrf_token_is_rejected(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('http://localhost:8011/register')->type('name', 'CSRF Browser')->type('email', 'csrf@example.test')
                ->select('role', 'customer')->type('password', 'password123')->type('password_confirmation', 'password123');
            // Laravel 13 accepts trusted same-origin fetch metadata; exercise a real cross-origin form.
            $browser->script('document.querySelector("input[name=_token]").remove(); document.querySelector("form").action="http://127.0.0.1:8011/register";');
            $browser->click('@register-submit')->waitForText('419')->assertSee('Page Expired');
        });
        $this->assertDatabaseCount('users', 0);
    }

    public static function forbiddenRolePages(): array
    {
        return [
            'vendor' => ['vendor', '/admin/food-submissions'],
            'customer' => ['customer', '/food-listings'],
            'relawan' => ['relawan', '/special-discounts'],
            'admin' => ['admin', '/donations'],
            'unknown role' => ['unknown', '/food-listings'],
        ];
    }

    #[Group('TC-F00-03')]
    #[DataProvider('forbiddenRolePages')]
    public function test_tc_f00_03_wrong_role_is_forbidden_in_browser(string $role, string $path): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->browse(function (Browser $browser) use ($user, $path) {
            $browser->loginAs($user)->visit($path)->assertSee('403');
        });
    }

    #[Group('TC-F00-03')]
    public function test_tc_f00_03_logout_cannot_be_triggered_by_get_navigation(): void
    {
        $user = User::factory()->create();
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/logout')->assertSee('405')
                ->visit('/dashboard')->assertSeeIn('@authenticated-heading', 'Anda berhasil masuk');
        });
    }
}
