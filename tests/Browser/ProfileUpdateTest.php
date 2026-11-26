<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

class ProfileUpdateTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
    }

    #[Group('TC-PBI02-02')]
    public function test_user_can_edit_save_and_clear_optional_profile_fields(): void
    {
        $user = User::factory()->create();
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->resize(1440, 1000)->visit('/login')
                ->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/profile')->click('@profile-edit')->waitForLocation('/profile/edit')
                ->assertPresent('#email[readonly]')->assertPresent('#role[readonly]')
                ->assertInputValue('#email', $user->email)
                ->type('name', 'Alil Profil Terbaru')->type('phone_number', '+62 812-3456-7890')
                ->type('address', 'Jalan Pangan 20, Bandung')->screenshot('pbi02-edit-desktop')
                ->click('@profile-save')->waitForLocation('/profile')
                ->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Alil Profil Terbaru')
                ->assertSeeIn('@profile-phone', '+62 812-3456-7890')
                ->assertSeeIn('@profile-address', 'Jalan Pangan 20, Bandung')
                ->click('@profile-edit')->waitForLocation('/profile/edit')
                ->clear('phone_number')->clear('address')->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-phone', 'Belum diisi')->assertSeeIn('@profile-address', 'Belum diisi');
        });
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Alil Profil Terbaru', 'phone_number' => null, 'address' => null]);
    }

    #[Group('TC-PBI02-03')]
    public function test_server_validation_shows_errors_and_preserves_input_on_mobile(): void
    {
        $user = User::factory()->create(['phone_number' => '08111111111']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $before = $user->fresh()->getRawOriginal();
        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->resize(500, 1000)
                ->visit('/profile/edit')->clear('name')->type('phone_number', '08222222222');
            // Exercise the server validation instead of the browser's required-field check.
            $browser->script('document.querySelector(\'[dusk="profile-edit-form"]\').noValidate = true;');
            $browser->click('@profile-save')->waitForText('Nama wajib diisi.')
                ->assertPathIs('/profile/edit')->assertPresent('#name.is-invalid')
                ->assertInputValue('phone_number', '08222222222')->screenshot('pbi02-edit-mobile-validation');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
        $this->assertSame($before, $user->fresh()->getRawOriginal());
    }

    #[Group('TC-PBI01-03')]
    public function test_guest_cannot_open_profile_editor(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/profile/edit')->waitForLocation('/login')->assertSee('Masuk ke SANTAP');
        });
    }

    #[Group('TC-PBI02-01')]
    public function test_tc_pbi02_01_tampered_profile_form_cannot_change_identity_or_owner(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $other = User::factory()->create(['role' => 'vendor']);
        $profile = $user->vendorProfile()->create(['vendor_name' => 'Usaha Sendiri', 'vendor_address' => 'Alamat Sendiri']);
        $otherProfile = $other->vendorProfile()->create(['vendor_name' => 'Usaha Lain', 'vendor_address' => 'Alamat Lain']);
        $this->beforeApplicationDestroyed(function () use ($user, $other) {
            $user->delete();
            $other->delete();
        });
        $before = $user->fresh()->getRawOriginal();
        $otherBefore = $other->fresh()->getRawOriginal();
        $otherBusinessBefore = $otherProfile->fresh()->getRawOriginal();
        $this->browse(function (Browser $browser) use ($user, $other, $otherProfile) {
            $browser->loginAs($user)->visit('/profile/edit?user_id='.$other->id.'&id='.$other->id)
                ->assertInputValue('#email', $user->email)->assertPresent('#email[readonly]')->assertPresent('#role[readonly]')
                ->type('name', 'Nama Diizinkan')->type('phone_number', '+62 800 0000 0000')
                ->type('address', 'Alamat Diizinkan')->type('vendor_name', 'Usaha Diizinkan')->type('vendor_address', 'Alamat Usaha Diizinkan');
            $payload = ['id' => $other->id, 'user_id' => $other->id, 'role' => 'admin', 'email' => 'forged@example.test',
                'password' => 'forged-password', 'remember_token' => 'forged-token', 'vendor_profile_id' => $otherProfile->id];
            $browser->script('const form = document.querySelector("[dusk=profile-edit-form]"); for (const [name,value] of Object.entries('.json_encode($payload).')) { const input=document.createElement("input"); input.type="hidden"; input.name=name; input.value=value; form.appendChild(input); }');
            $browser->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Nama Diizinkan')->assertSeeIn('@profile-email', $user->email)
                ->assertSeeIn('@profile-role', 'Vendor')->assertSeeIn('@profile-vendor-name', 'Usaha Diizinkan')
                ->assertDontSee($other->email)->assertDontSee('forged-password');
            foreach (['/users/'.$other->id.'/profile', '/profile/'.$other->id, '/users/'.$other->id.'/profile/edit', '/profile/'.$other->id.'/edit'] as $path) {
                $browser->visit($path)->assertSee('404');
            }
        });
        foreach (['id', 'email', 'role', 'password', 'remember_token', 'email_verified_at'] as $field) {
            $this->assertSame($before[$field], $user->fresh()->getRawOriginal($field));
        }
        $this->assertSame($otherBefore, $other->fresh()->getRawOriginal());
        $this->assertSame($otherBusinessBefore, $otherProfile->fresh()->getRawOriginal());
        $this->assertSame($user->id, $profile->fresh()->user_id);
    }

    #[Group('TC-PBI02-02')]
    public function test_omitted_contact_controls_preserve_existing_values(): void
    {
        $user = User::factory()->create(['phone_number' => '081234567890', 'address' => 'Alamat Tetap']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/profile/edit')->type('name', 'Nama Saja');
            $browser->script('document.querySelector("#phone_number").removeAttribute("name"); document.querySelector("#address").removeAttribute("name");');
            $browser->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Nama Saja')->assertSeeIn('@profile-phone', '081234567890')->assertSeeIn('@profile-address', 'Alamat Tetap');
        });
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone_number' => '081234567890', 'address' => 'Alamat Tetap']);
    }

    public static function validProfileBoundaries(): array
    {
        return [
            'name 1 254 255' => ['name', [1, 254, 255], 'profile-name'],
            'phone 29 30' => ['phone_number', [29, 30], 'profile-phone'],
            'address 1999 2000' => ['address', [1999, 2000], 'profile-address'],
            'business name 254 255' => ['vendor_name', [254, 255], 'profile-vendor-name'],
            'business address 1999 2000' => ['vendor_address', [1999, 2000], 'profile-vendor-address'],
        ];
    }

    #[Group('TC-PBI02-04')]
    #[DataProvider('validProfileBoundaries')]
    public function test_tc_pbi02_04_valid_boundaries_are_saved_without_truncation(string $field, array $lengths, string $display): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user, $field, $lengths, $display) {
            $browser->loginAs($user);
            foreach ($lengths as $length) {
                $value = str_repeat('x', $length);
                $browser->visit('/profile/edit')->type($field, $value)->click('@profile-save')
                    ->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')->assertSeeIn('@'.$display, $value)
                    ->visit('/profile/edit')->assertInputValue($field, $value);
                $record = str_starts_with($field, 'vendor_') ? $user->fresh()->vendorProfile : $user->fresh();
                $this->assertSame($value, $record->getAttribute($field));
            }
        });
    }

    public static function invalidProfileFields(): array
    {
        return [
            'name' => ['name', 255, 'Nama'],
            'phone' => ['phone_number', 30, 'Nomor telepon'],
            'address' => ['address', 2000, 'Alamat'],
            'business name' => ['vendor_name', 255, 'Nama usaha'],
            'business address' => ['vendor_address', 2000, 'Alamat usaha'],
        ];
    }

    #[Group('TC-PBI02-05')]
    #[DataProvider('invalidProfileFields')]
    public function test_tc_pbi02_05_overlimit_and_array_inputs_are_rejected(string $field, int $maximum, string $label): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $profile = $user->vendorProfile()->create(['vendor_name' => 'Usaha Awal', 'vendor_address' => 'Alamat Awal']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $before = [$user->fresh()->getRawOriginal(), $profile->fresh()->getRawOriginal()];
        $this->browse(function (Browser $browser) use ($user, $field, $maximum, $label, $before, $profile) {
            $browser->loginAs($user);
            foreach (['overlimit', 'array'] as $kind) {
                $browser->visit('/profile/edit');
                // Bypass client restrictions only to exercise hostile submissions at the server.
                $browser->script('document.querySelector("[dusk=profile-edit-form]").noValidate=true; document.querySelector("#'.$field.'").removeAttribute("maxlength");');
                $browser->type('#'.$field, $kind === 'overlimit' ? str_repeat('x', $maximum + 1) : 'invalid');
                if ($kind === 'array') {
                    $browser->script('document.querySelector("#'.$field.'").name = "'.$field.'[]";');
                }
                $message = $kind === 'overlimit' ? $label.' maksimal '.$maximum.' karakter.' : $label.' harus berupa teks.';
                $browser->click('@profile-save')->waitFor('#'.$field.'.is-invalid')->assertPathIs('/profile/edit')
                    ->assertSeeIn('@validation-errors', $message);
                $this->assertSame($before, [$user->fresh()->getRawOriginal(), $profile->fresh()->getRawOriginal()]);
            }
        });
    }

    #[Group('TC-PBI02-05')]
    public function test_tc_pbi02_05_html_is_visible_as_text_and_not_executed(): void
    {
        $user = User::factory()->create();
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $name = '<script>window.profileXss=true</script>';
        $address = '<img src=x onerror="window.profileXss=true">';
        $this->browse(function (Browser $browser) use ($user, $name, $address) {
            $browser->loginAs($user)->visit('/profile/edit')->type('name', $name)->type('address', $address)
                ->click('@profile-save')->waitForLocation('/profile')->assertSeeIn('@profile-name', $name)
                ->assertSeeIn('@profile-address', $address)->assertMissing('[dusk=profile-name] script')->assertMissing('[dusk=profile-address] img');
            $this->assertFalse($browser->script('return window.profileXss === true;')[0]);
            $browser->visit('/profile/edit')->assertInputValue('name', $name)->assertInputValue('address', $address);
            $this->assertFalse($browser->script('return window.profileXss === true;')[0]);
        });
    }

    public static function unsupportedProfileMethods(): array
    {
        return ['POST' => ['POST'], 'PUT' => ['PUT'], 'DELETE' => ['DELETE']];
    }

    #[Group('TC-PBI02-05')]
    #[DataProvider('unsupportedProfileMethods')]
    public function test_tc_pbi02_05_unsupported_form_methods_do_not_mutate_profile(string $method): void
    {
        $user = User::factory()->create();
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $before = $user->fresh()->getRawOriginal();
        $this->browse(function (Browser $browser) use ($user, $method) {
            $browser->loginAs($user)->visit('/profile/edit')->type('name', 'Tidak Boleh Disimpan');
            $browser->script('document.querySelector("input[name=_method]").value = '.json_encode($method).';');
            $browser->click('@profile-save')->waitForText('405');
        });
        $this->assertSame($before, $user->fresh()->getRawOriginal());
    }
}
