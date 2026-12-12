<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class FinalSprintUxTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->assertSuccessful();
    }

    private function account(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->beforeApplicationDestroyed(fn () => $user->delete());

        return $user;
    }

    public function test_admin_reviews_cancels_then_confirms_only_selected_rejection_on_mobile(): void
    {
        $admin = $this->account('admin');
        $vendor = $this->account('vendor');
        $a = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Makanan pertama']);
        $b = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Makanan kedua']);
        $this->browse(function (Browser $browser) use ($admin, $a, $b) {
            $browser->resize(500, 1000)->visit('/login')->type('email', $admin->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/admin/food-submissions')
                ->type('#revision_notes_'.$a->id, 'Perbaiki foto pertama')
                ->click('@review-rejection-'.$a->id)->waitFor('#reject-modal-'.$a->id.'.show')
                ->assertSeeIn('@rejection-preview-'.$a->id, 'Perbaiki foto pertama')
                ->assertMissing('#reject-modal-'.$b->id.'.show')
                ->click('@cancel-rejection-'.$a->id)->waitUntilMissing('#reject-modal-'.$a->id.'.show');
            $this->assertSame('pending', $a->fresh()->approval_status);
            $browser->type('#revision_notes_'.$b->id, 'Perbaiki label kedua')
                ->click('@review-rejection-'.$b->id)->waitFor('#reject-modal-'.$b->id.'.show')
                ->assertSeeIn('#reject-modal-'.$b->id, 'Makanan kedua')
                ->assertSeeIn('@rejection-preview-'.$b->id, 'Perbaiki label kedua')
                ->screenshot('final-admin-rejection-mobile');
            $browser->script("const button = document.querySelector('[dusk=\"confirm-rejection-".$b->id."\"]'); button.click(); button.click();");
            $browser->waitForText('Pengajuan makanan berhasil ditolak.');
        });
        $this->assertSame('pending', $a->fresh()->approval_status);
        $this->assertSame('rejected', $b->fresh()->approval_status);
        $this->assertSame('Perbaiki label kedua', $b->fresh()->revision_notes);
    }

    public function test_vendor_can_open_and_close_only_selected_revision_notes(): void
    {
        $vendor = $this->account('vendor');
        $a = FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => 'rejected', 'revision_notes' => 'Revisi untuk makanan pertama']);
        $b = FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => 'rejected', 'revision_notes' => 'Revisi untuk makanan kedua']);
        $this->browse(function (Browser $browser) use ($vendor, $a, $b) {
            $browser->resize(1440, 1000)->visit('/login')->type('email', $vendor->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->visit('/food-listings')
                ->assertMissing('@revision-panel-'.$a->id)->assertMissing('@revision-panel-'.$b->id)
                ->click('@revision-toggle-'.$a->id)->waitFor('#revision-notes-'.$a->id.'.show')
                ->assertSeeIn('@revision-panel-'.$a->id, $a->revision_notes)
                ->assertDontSeeIn('@revision-panel-'.$a->id, $b->revision_notes)
                ->assertMissing('@revision-panel-'.$b->id)
                ->click('@revision-toggle-'.$a->id)->waitUntilMissing('#revision-notes-'.$a->id.'.show')
                ->click('@revision-toggle-'.$b->id)->waitFor('#revision-notes-'.$b->id.'.show')
                ->assertSeeIn('@revision-panel-'.$b->id, $b->revision_notes)
                ->screenshot('final-vendor-revision-collapse');
        });
    }

    public function test_customer_cannot_submit_forged_delivery_but_can_order_pickup(): void
    {
        $customer = $this->account('customer');
        $vendor = $this->account('vendor');
        $listing = FoodListing::factory()->approved()->specialDiscount()->create(['user_id' => $vendor->id,
            'initial_quantity' => 5, 'available_quantity' => 5, 'price' => 10000]);
        $this->browse(function (Browser $browser) use ($customer, $listing) {
            $browser->resize(1440, 1000)->visit('/login')->type('email', $customer->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->visit('/orders/create/'.$listing->id)
                ->assertMissing('#pickup_method option[value="delivery"]')
                ->assertMissing('#card-pickup-delivery')->assertSeeIn('@delivery-unavailable', 'Delivery belum tersedia');
            $browser->script("const select = document.getElementById('pickup_method'); select.add(new Option('Delivery', 'delivery')); select.value = 'delivery';");
            $browser->scrollIntoView('@submit-order-button')->waitUntilEnabled('@submit-order-button')->click('@submit-order-button')->waitForText('Vendor ini tidak menyediakan layanan delivery. Silakan pilih pickup.');
            $this->assertDatabaseCount('orders', 0);
            $this->assertSame(5, $listing->fresh()->available_quantity);
            $browser->select('pickup_method', 'pickup')->clear('@quantity-input')->type('@quantity-input', '2')
                ->assertSeeIn('@estimated-total', 'Rp 20.000')
                ->click('@submit-order-button')->waitForText('Pesanan Special Discount berhasil dibuat.')
                ->assertSeeIn('@order-status', 'Menunggu Konfirmasi')
                ->assertSeeIn('@payment-status', 'Belum Dibayar')->screenshot('final-pickup-order');
        });
        $this->assertSame('pickup', Order::sole()->pickup_method);
        $this->assertSame(3, $listing->fresh()->available_quantity);
    }
}

