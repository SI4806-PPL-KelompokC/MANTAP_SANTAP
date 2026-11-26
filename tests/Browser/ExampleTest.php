
<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_guest_can_open_santap_homepage_and_follow_login_link(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->assertPathIs('/')
                ->assertSeeIn('h1', 'Selamat datang di SANTAP')
                ->assertSeeLink('Daftar akun')
                ->assertSeeLink('Masuk')
                ->clickLink('Masuk')
                ->waitForLocation('/login')
                ->assertPresent('input[name="email"]')
                ->assertPresent('input[name="password"]');
        });
    }
}
