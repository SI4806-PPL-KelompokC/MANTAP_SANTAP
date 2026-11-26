<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

class ProfileTest extends DuskTestCase
{
    use DatabaseMigrations;

    #[Group('TC-PBI01-01')]
    #[Group('TC-PBI02-01')]
    public function test_user_can_open_own_profile_from_navigation(): void
    {
        $user = User::factory()->create([
            'name' => 'Alil Pengguna',
            'email' => 'alil@example.test',
            'role' => 'vendor',
            'phone_number' => '081234567890',
            'address' => 'Jalan Pangan 12, Bandung',
        ]);
        $other = User::factory()->create(['email' => 'private@example.test']);

        $this->browse(function (Browser $browser) use ($user, $other) {
            $browser->resize(1440, 1000)->visit('/login')
                ->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->click('@account-menu-toggle')->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@profile-link')->waitForLocation('/profile')
                ->assertSeeIn('@profile-name', $user->name)
                ->assertSeeIn('@profile-email', $user->email)
                ->assertSeeIn('@profile-role', 'Vendor')
                ->assertSeeIn('@profile-phone', $user->phone_number)
                ->assertSeeIn('@profile-address', $user->address)
                ->assertDontSee($other->email)
                ->assertDontSee($user->getRawOriginal('password'))
                ->screenshot('pbi01-profile-desktop')
                ->visit('/profile?user_id='.$other->id)
                ->assertSeeIn('@profile-email', $user->email)
                ->assertDontSee($other->email);
        });
    }

    #[DataProvider('emptyOptionalFields')]
    #[Group('TC-PBI01-02')]
    public function test_optional_fields_are_readable_on_mobile(?string $value): void
    {
        $user = User::factory()->create(['phone_number' => $value, 'address' => $value]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->resize(500, 900)->visit('/profile')
                ->assertSeeIn('@profile-phone', 'Belum diisi')
                ->assertSeeIn('@profile-address', 'Belum diisi')
                ->screenshot('pbi01-profile-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    #[Group('TC-PBI01-03')]
    public function test_guest_is_sent_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/profile')->waitForLocation('/login')->assertSee('Masuk ke SANTAP');
        });
    }

    public static function emptyOptionalFields(): array
    {
        return ['null' => [null], 'empty string' => [''], 'whitespace' => ['   ']];
    }

    #[Group('TC-PBI01-03')]
    public function test_guest_cannot_submit_a_profile_form_with_valid_csrf(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login');
            // A guest can obtain a CSRF token, but still cannot update a profile.
            $browser->script(<<<'JS'
const form = document.querySelector('form');
form.action = '/profile';
form.noValidate = true;
for (const [name, value] of Object.entries({_method: 'PATCH', name: 'Guest', vendor_name: 'Usaha Guest'})) {
    const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; form.appendChild(input);
}
JS);
            $browser->waitForReload(fn (Browser $page) => $page->click('@login-submit'))
                ->assertPathIs('/login')->assertSee('Masuk ke SANTAP');
        });
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('vendor_profiles', 0);
    }
}
