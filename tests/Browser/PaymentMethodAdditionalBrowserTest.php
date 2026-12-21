<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\PaymentMethod;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class PaymentMethodAdditionalBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Helper membuat Vendor.
     */
    private function createVendor(): User
    {
        return User::factory()->create([
            'role' => 'vendor',
        ]);
    }

    /**
     * AT-22-01:
     * Vendor dapat menambahkan metode pembayaran Transfer.
     */
    public function test_vendor_can_add_transfer_method(): void
    {
        $vendor = $this->createVendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit('/vendor/payment-methods/create')
                ->assertSee('Metode Pembayaran');

            $browser->type('account_name', 'Michael William')
                ->radio('type', 'transfer')
                ->type('bank_name', 'BCA')
                ->type('account_number', '1234567890')
                ->press('Simpan')
                ->waitForText('Metode pembayaran berhasil ditambahkan.')
                ->assertSee('Metode pembayaran berhasil ditambahkan.');
        });

        $this->assertDatabaseHas('payment_methods', [
            'vendor_id' => $vendor->id,
            'account_name' => 'Michael William',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
        ]);
    }

    /**
     * AT-22-02:
     * Vendor dapat mengedit metode pembayaran.
     */
    public function test_vendor_can_edit_payment_method(): void
    {
        $vendor = $this->createVendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => 'transfer',
            'account_name' => 'Nama Lama',
            'bank_name' => 'BCA',
            'account_number' => '111111',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $method) {
            $browser->loginAs($vendor)
                ->visit('/vendor/payment-methods')
                ->assertSee('Nama Lama')
                ->click("@edit-payment-{$method->id}")
                ->type('account_name', 'Nama Baru')
                ->type('bank_name', 'BRI')
                ->type('account_number', '222222')
                ->press('Simpan')
                ->waitForText('Metode pembayaran berhasil diperbarui.')
                ->assertSee('Metode pembayaran berhasil diperbarui.');
        });

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'account_name' => 'Nama Baru',
            'bank_name' => 'BRI',
            'account_number' => '222222',
        ]);
    }

    /**
     * AT-22-03:
     * Vendor dapat menonaktifkan metode pembayaran.
     */
    public function test_vendor_can_deactivate_transfer_method(): void
    {
        $vendor = $this->createVendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => 'transfer',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $method) {
            $browser->loginAs($vendor)
                ->visit('/vendor/payment-methods')
                ->click("@toggle-payment-{$method->id}")
                ->waitForText('Status metode pembayaran berhasil diperbarui.');
        });

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'is_active' => false,
        ]);
    }

    /**
     * AT-22-04:
     * Vendor melihat validasi ketika data Transfer kosong
     * dan dapat berpindah tampilan QRIS.
     */
    public function test_vendor_sees_validation_errors_and_qris_section_toggles(): void
    {
        $vendor = $this->createVendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit('/vendor/payment-methods/create')
                ->assertSee('Metode Pembayaran')
                ->click('@type-qris')
                ->assertVisible('#section-qris')
                ->assertMissing('#section-transfer')
                ->click('@type-transfer')
                ->assertVisible('#section-transfer')
                ->press('Simpan')
                ->waitForText('Nama penerima wajib diisi.')
                ->assertSee('Nama penerima wajib diisi.')
                ->assertSee('Nama bank wajib diisi.')
                ->assertSee('Nomor rekening wajib diisi.');
        });
    }

    /**
     * AT-22-05:
     * Customer tidak dapat mengakses halaman metode pembayaran Vendor.
     */
    public function test_customer_cannot_access_payment_method_pages(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit('/vendor/payment-methods')
                ->assertSee('403')->assertMissing('@payment-method-form');
        });
    }
}
