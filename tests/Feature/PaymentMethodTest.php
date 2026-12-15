<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    private function transferPayload(array $override = []): array
    {
        return array_merge([
            'type' => 'transfer',
            'account_name' => 'Toko Roti Segar',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'instructions' => 'Cantumkan kode pesanan.',
        ], $override);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('vendor.payment-methods.index'))->assertRedirect(route('login'));
        $this->post(route('vendor.payment-methods.store'), $this->transferPayload())->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_are_forbidden(): void
    {
        $method = PaymentMethod::factory()->create();

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('vendor.payment-methods.index'))->assertForbidden();
            $this->actingAs($user)->get(route('vendor.payment-methods.create'))->assertForbidden();
            $this->actingAs($user)->post(route('vendor.payment-methods.store'), $this->transferPayload())->assertForbidden();
            $this->actingAs($user)->patch(route('vendor.payment-methods.toggle', $method))->assertForbidden();
        }

        $this->assertDatabaseCount('payment_methods', 1);
    }

    public function test_index_shows_only_own_methods(): void
    {
        $vendor = $this->vendor();
        PaymentMethod::factory()->create(['vendor_id' => $vendor->id, 'account_name' => 'Milik Saya']);
        PaymentMethod::factory()->create(['account_name' => 'Milik Vendor Lain']);

        $this->actingAs($vendor)->get(route('vendor.payment-methods.index'))
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertDontSee('Milik Vendor Lain');
    }

    public function test_index_shows_empty_state(): void
    {
        $this->actingAs($this->vendor())->get(route('vendor.payment-methods.index'))
            ->assertOk()
            ->assertSee('Belum ada metode pembayaran');
    }

    public function test_vendor_can_create_transfer_method(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload())
            ->assertRedirect(route('vendor.payment-methods.index'));

        $this->assertDatabaseHas('payment_methods', [
            'vendor_id' => $vendor->id,
            'type' => 'transfer',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);
    }

    public function test_vendor_can_create_qris_method_with_image(): void
    {
        Storage::fake('public');
        $vendor = $this->vendor();

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), [
            'type' => 'qris',
            'account_name' => 'Toko Roti Segar',
            'qris_image' => UploadedFile::fake()->image('qris.png'),
            'bank_name' => 'IGNORED',
            'account_number' => '99999',
        ])->assertRedirect(route('vendor.payment-methods.index'));

        $method = PaymentMethod::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('qris', $method->type);
        $this->assertNull($method->bank_name);
        $this->assertNull($method->account_number);
        Storage::disk('public')->assertExists($method->qris_image);
    }

    public function test_transfer_validation_errors(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), [
            'type' => 'transfer',
            'account_name' => '',
            'bank_name' => '',
            'account_number' => 'abc',
        ])->assertSessionHasErrors(['account_name', 'bank_name', 'account_number']);

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload(['account_number' => '1234']))
            ->assertSessionHasErrors('account_number');
        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload(['account_number' => str_repeat('1', 31)]))
            ->assertSessionHasErrors('account_number');
        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload(['instructions' => str_repeat('a', 1001)]))
            ->assertSessionHasErrors('instructions');

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_invalid_or_cash_type_is_rejected(): void
    {
        $vendor = $this->vendor();

        foreach (['tunai', 'cash', '', 'gateway'] as $type) {
            $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload(['type' => $type]))
                ->assertSessionHasErrors('type');
        }

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_qris_requires_valid_image(): void
    {
        Storage::fake('public');
        $vendor = $this->vendor();

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), [
            'type' => 'qris', 'account_name' => 'Toko',
        ])->assertSessionHasErrors('qris_image');

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), [
            'type' => 'qris', 'account_name' => 'Toko',
            'qris_image' => UploadedFile::fake()->create('qris.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('qris_image');

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_mass_assignment_of_vendor_and_active_is_ignored(): void
    {
        $vendor = $this->vendor();
        $other = $this->vendor();

        $this->actingAs($vendor)->post(route('vendor.payment-methods.store'), $this->transferPayload([
            'vendor_id' => $other->id,
            'is_active' => false,
        ]))->assertRedirect();

        $method = PaymentMethod::firstOrFail();
        $this->assertSame($vendor->id, $method->vendor_id);
        $this->assertTrue($method->is_active);
    }

    public function test_vendor_can_update_own_transfer_method_but_not_type(): void
    {
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($vendor)->get(route('vendor.payment-methods.edit', $method))->assertOk();

        $this->actingAs($vendor)->put(route('vendor.payment-methods.update', $method), $this->transferPayload([
            'type' => 'qris',
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
        ]))->assertRedirect(route('vendor.payment-methods.index'));

        $method->refresh();
        $this->assertSame('transfer', $method->type);
        $this->assertSame('Mandiri', $method->bank_name);
        $this->assertSame('9876543210', $method->account_number);
    }

    public function test_vendor_can_replace_qris_image_and_old_file_is_removed(): void
    {
        Storage::fake('public');
        $vendor = $this->vendor();
        Storage::disk('public')->put('payment-methods/old.png', 'x');
        $method = PaymentMethod::factory()->qris()->create([
            'vendor_id' => $vendor->id,
            'qris_image' => 'payment-methods/old.png',
        ]);

        $this->actingAs($vendor)->put(route('vendor.payment-methods.update', $method), [
            'account_name' => 'Nama Baru',
            'qris_image' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect(route('vendor.payment-methods.index'));

        $method->refresh();
        $this->assertSame('Nama Baru', $method->account_name);
        $this->assertNotSame('payment-methods/old.png', $method->qris_image);
        Storage::disk('public')->assertMissing('payment-methods/old.png');
        Storage::disk('public')->assertExists($method->qris_image);
    }

    public function test_qris_update_without_new_image_keeps_existing(): void
    {
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->qris()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($vendor)->put(route('vendor.payment-methods.update', $method), [
            'account_name' => 'Tanpa Ganti Gambar',
        ])->assertRedirect(route('vendor.payment-methods.index'));

        $this->assertSame('payment-methods/sample-qris.png', $method->fresh()->qris_image);
    }

    public function test_vendor_can_toggle_active_status(): void
    {
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        $this->actingAs($vendor)->patch(route('vendor.payment-methods.toggle', $method))->assertRedirect();
        $this->assertFalse($method->fresh()->is_active);

        $this->actingAs($vendor)->patch(route('vendor.payment-methods.toggle', $method))->assertRedirect();
        $this->assertTrue($method->fresh()->is_active);
    }

    public function test_other_vendor_cannot_view_edit_update_or_toggle(): void
    {
        $owner = $this->vendor();
        $intruder = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $owner->id, 'account_name' => 'Asli']);

        $this->actingAs($intruder)->get(route('vendor.payment-methods.edit', $method))->assertForbidden();
        $this->actingAs($intruder)->put(route('vendor.payment-methods.update', $method), $this->transferPayload(['account_name' => 'Diretas']))->assertForbidden();
        $this->actingAs($intruder)->patch(route('vendor.payment-methods.toggle', $method))->assertForbidden();

        $method->refresh();
        $this->assertSame('Asli', $method->account_name);
        $this->assertTrue($method->is_active);
    }

    public function test_active_scope_returns_only_active_methods_of_the_vendor(): void
    {
        $vendor = $this->vendor();
        $active = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);
        PaymentMethod::factory()->inactive()->create(['vendor_id' => $vendor->id]);
        PaymentMethod::factory()->create();

        $ids = PaymentMethod::active()->forVendor($vendor->id)->pluck('id')->all();

        $this->assertSame([$active->id], $ids);
    }
}
