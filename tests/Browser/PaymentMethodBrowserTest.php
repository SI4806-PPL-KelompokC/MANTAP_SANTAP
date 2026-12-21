<?php

namespace Tests\Browser;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PaymentMethodBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function vendor(): User
    {
        return User::factory()->create([
            'name' => 'Vendor PBI 22',
            'email' => 'vendor-pbi22@example.test',
            'role' => 'vendor',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_vendor_can_add_edit_and_deactivate_transfer_method(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@payment-methods-link')
                ->assertSee('Belum ada metode pembayaran')
                ->click('@add-payment-method')
                ->assertSee('Tambah Metode Pembayaran')
                ->type('account_name', 'Toko Roti Segar')
                ->type('bank_name', 'BCA')
                ->type('account_number', '1234567890')
                ->press('Simpan')
                ->waitForText('Metode pembayaran berhasil ditambahkan.')
                ->assertSee('Toko Roti Segar')
                ->assertSee('BCA — 1234567890')
                ->screenshot('pbi22-create');

            $method = PaymentMethod::firstOrFail();

            $browser->click("@edit-payment-{$method->id}")
                ->type('account_name', 'Toko Roti Baru')
                ->press('Simpan')
                ->waitForText('Metode pembayaran berhasil diperbarui.')
                ->assertSee('Toko Roti Baru')
                ->click("@toggle-payment-{$method->id}")
                ->waitForText('Status metode pembayaran berhasil diperbarui.')
                ->assertSeeIn("@payment-status-{$method->id}", 'Nonaktif')
                ->screenshot('pbi22-deactivate');
        });

        $this->assertDatabaseHas('payment_methods', ['vendor_id' => $vendor->id, 'account_name' => 'Toko Roti Baru', 'is_active' => false]);
    }

    public function test_vendor_sees_validation_errors_and_qris_section_toggles(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/payment-methods/create')
                ->assertVisible('#section-transfer')
                ->click('@type-qris')
                ->assertVisible('#section-qris')
                ->assertMissing('#section-transfer')
                ->click('@type-transfer')
                ->press('Simpan')
                ->waitForText('Nama penerima wajib diisi.')
                ->assertSee('Nama penerima wajib diisi.')
                ->assertSee('Nama bank wajib diisi.')
                ->assertSee('Nomor rekening wajib diisi.')
                ->screenshot('pbi22-validation');
        });

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_customer_cannot_access_payment_method_pages(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer-pbi22@example.test',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->visit('/login')
                ->type('#email', $customer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->assertMissing('@payment-methods-link')
                ->visit('/vendor/payment-methods')
                ->assertSee('403');
        });
    }
}
