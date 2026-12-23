<?php

namespace Tests\Browser;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-22 — Vendor Mengelola Metode Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * Story: Sebagai Vendor, saya ingin mengatur metode pembayaran agar
 * Customer mengetahui pilihan pembayaran yang tersedia.
 *
 * Strategi pengujian (partitioning):
 * - Partisi tipe metode: transfer (field teks) vs qris (upload gambar).
 * - Partisi hasil: happy path (tambah/ubah/toggle berhasil) vs kondisi
 *   batas (field wajib kosong per tipe) vs otorisasi (role selain vendor,
 *   vendor lain tidak boleh mengubah/toggle milik vendor lain).
 * - Setiap test memverifikasi baik hasil di UI maupun di database, karena
 *   UI yang "terlihat benar" tidak membuktikan data tersimpan benar.
 *
 * Jalankan hanya file ini:
 *   php artisan dusk --filter=Pbi22PaymentMethodBrowserTest
 */
class Pbi22PaymentMethodBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function vendor(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'vendor'], $attrs));
    }

    private function customer(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'customer'], $attrs));
    }

    // =========================================================================
    // Happy path — Transfer Bank
    // =========================================================================

    public function test_vendor_can_add_transfer_payment_method(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.index'))
                ->assertSee('Belum ada metode pembayaran')
                ->click('@add-payment-method')
                ->assertSee('Tambah Metode Pembayaran')
                ->radio('type', 'transfer')
                ->type('account_name', 'Toko Roti Segar')
                ->type('bank_name', 'BCA')
                ->type('account_number', '1234567890')
                ->press('@payment-method-save')
                ->waitForText('Metode pembayaran berhasil ditambahkan.')
                ->assertSee('Toko Roti Segar')
                ->assertSee('BCA — 1234567890');
        });

        $this->assertDatabaseHas('payment_methods', [
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => 'Toko Roti Segar',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);
    }

    // =========================================================================
    // Happy path — QRIS (dengan upload gambar sungguhan)
    // =========================================================================

    public function test_vendor_can_add_qris_payment_method_with_image_upload(): void
    {
        $vendor = $this->vendor();
        $fixture = __DIR__ . '/fixtures/sample-qris.png';

        $this->browse(function (Browser $browser) use ($vendor, $fixture) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.create'))
                ->radio('type', 'qris')
                ->assertVisible('#section-qris')
                ->assertMissing('#section-transfer')
                ->type('account_name', 'Toko Roti Segar')
                ->attach('qris_image', $fixture)
                ->press('@payment-method-save')
                ->waitForText('Metode pembayaran berhasil ditambahkan.')
                ->assertSee('Toko Roti Segar')
                ->assertSee('Gambar QRIS');
        });

        $method = PaymentMethod::where('vendor_id', $vendor->id)->firstOrFail();

        $this->assertSame(PaymentMethod::TYPE_QRIS, $method->type);
        $this->assertNotNull($method->qris_image);
        $this->assertTrue(
            \Illuminate\Support\Facades\Storage::disk('public')->exists($method->qris_image),
            'Gambar QRIS yang diunggah harus benar-benar tersimpan di storage.'
        );
    }

    // =========================================================================
    // Happy path — Edit & Toggle aktif/nonaktif
    // =========================================================================

    public function test_vendor_can_edit_own_transfer_method(): void
    {
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => 'Nama Lama',
            'bank_name' => 'BCA',
            'account_number' => '111111',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $method) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.index'))
                ->assertSee('Nama Lama')
                ->click("@edit-payment-{$method->id}")
                ->assertSee('Ubah Metode Pembayaran')
                ->clear('account_name')
                ->type('account_name', 'Nama Baru')
                ->clear('bank_name')
                ->type('bank_name', 'BRI')
                ->clear('account_number')
                ->type('account_number', '222222')
                ->press('@payment-method-save')
                ->waitForText('Metode pembayaran berhasil diperbarui.')
                ->assertSee('Nama Baru')
                ->assertSee('BRI — 222222');
        });

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'account_name' => 'Nama Baru',
            'bank_name' => 'BRI',
            'account_number' => '222222',
        ]);
    }

    public function test_vendor_can_deactivate_and_reactivate_method(): void
    {
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $method) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.index'))
                ->assertSeeIn("@payment-status-{$method->id}", 'Aktif')
                ->click("@toggle-payment-{$method->id}")
                ->waitForText('Status metode pembayaran berhasil diperbarui.')
                ->assertSeeIn("@payment-status-{$method->id}", 'Nonaktif')
                ->click("@toggle-payment-{$method->id}")
                ->waitForText('Status metode pembayaran berhasil diperbarui.')
                ->assertSeeIn("@payment-status-{$method->id}", 'Aktif');
        });

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'is_active' => true,
        ]);
    }

    // =========================================================================
    // Kondisi batas — validasi field wajib per tipe
    // =========================================================================

    public function test_transfer_fields_are_required(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.create'))
                ->radio('type', 'transfer')
                ->press('@payment-method-save')
                ->waitForText('Nama penerima wajib diisi.')
                ->assertSee('Nama penerima wajib diisi.')
                ->assertSee('Nama bank wajib diisi.')
                ->assertSee('Nomor rekening wajib diisi.');
        });

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_qris_image_is_required(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.create'))
                ->radio('type', 'qris')
                ->assertVisible('#section-qris')
                ->assertMissing('#section-transfer')
                ->type('account_name', 'Toko Tanpa Gambar')
                ->press('@payment-method-save')
                ->waitForText('Gambar QRIS wajib diunggah.')
                ->assertSee('Gambar QRIS wajib diunggah.');
        });

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_type_selection_toggles_correct_section(): void
    {
        $vendor = $this->vendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.payment-methods.create'))
                ->assertVisible('#section-transfer')
                ->click('@type-qris')
                ->assertVisible('#section-qris')
                ->assertMissing('#section-transfer')
                ->click('@type-transfer')
                ->assertVisible('#section-transfer')
                ->assertMissing('#section-qris');
        });
    }

    // =========================================================================
    // Otorisasi — role lain & kepemilikan antar-vendor
    // =========================================================================

    public function test_customer_cannot_access_payment_method_pages(): void
    {
        $customer = $this->customer();

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit(route('dashboard'))
                ->assertMissing('@payment-methods-link')
                ->visit(route('vendor.payment-methods.index'))
                ->assertSee('403');
        });
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('vendor.payment-methods.index'))
                ->assertRouteIs('login');
        });
    }

    public function test_vendor_cannot_edit_another_vendors_method(): void
    {
        $vendorA = $this->vendor();
        $vendorB = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendorB->id]);

        $this->browse(function (Browser $browser) use ($vendorA, $method) {
            $browser->loginAs($vendorA)
                ->visit(route('vendor.payment-methods.edit', $method))
                ->assertSee('403');
        });
    }

    
public function test_vendor_cannot_toggle_another_vendors_method(): void
{
    $vendorA = $this->vendor();
    $vendorB = $this->vendor();

    $method = PaymentMethod::factory()->create([
        'vendor_id' => $vendorB->id,
        'is_active' => true,
    ]);

    $this->browse(function (Browser $browser) use ($vendorA, $method) {
        $browser->loginAs($vendorA)
            ->visitRoute('vendor.payment-methods.index');

        // Membuat request PATCH secara langsung
        $browser->script(implode("\n", [
            "const form = document.createElement('form');",
            "form.method = 'POST';",
            "form.action = '" . route('vendor.payment-methods.toggle', $method) . "';",

            "const csrf = document.createElement('input');",
            "csrf.type = 'hidden';",
            "csrf.name = '_token';",
            "csrf.value = '" . csrf_token() . "';",
            "form.appendChild(csrf);",

            "const methodInput = document.createElement('input');",
            "methodInput.type = 'hidden';",
            "methodInput.name = '_method';",
            "methodInput.value = 'PATCH';",
            "form.appendChild(methodInput);",

            "document.body.appendChild(form);",
            "form.submit();",
        ]));

        // Tunggu halaman response 403
        $browser->waitForText('403', 10);
    });

    // Pastikan metode pembayaran milik Vendor B tidak berubah
    $this->assertDatabaseHas('payment_methods', [
        'id' => $method->id,
        'vendor_id' => $vendorB->id,
        'is_active' => true,
    ]);
}
}