<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinalSprintUxTest extends TestCase
{
    use RefreshDatabase;

    public static function pickupInputs(): array
    {
        return [['pickup'], [null], ['omitted']];
    }

    #[DataProvider('pickupInputs')]
    public function test_pickup_order_preserves_stock_price_and_initial_detail(?string $method): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create([
                'available_quantity' => 5,
                'price' => 12500,
            ]);

        $payload = ['quantity' => 2];

        if ($method !== 'omitted') {
            $payload['pickup_method'] = $method;
        }

        $this->actingAs($customer)
            ->post(route('orders.store', $listing), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::sole();

        $this->assertSame('pickup', $order->pickup_method);
        $this->assertSame('25000.00', $order->total_price);
        $this->assertSame(3, $listing->fresh()->available_quantity);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('unpaid', $order->payment_status);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_code);
    }

    public function test_forged_delivery_is_rejected_without_order_or_stock_changes(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create(['available_quantity' => 5]);

        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->post(route('orders.store', $listing), [
                'quantity' => 2,
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Contoh No. 10, Bandung',
            ])
            ->assertSessionHasErrors('pickup_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_customer_can_place_delivery_order_when_vendor_offers_delivery(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create([
                'available_quantity' => 5,
                'price' => 12500,
            ]);

        $listing->user->vendorProfile()->create([
            'offers_delivery' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.store', $listing), [
                'quantity' => 2,
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Contoh No. 10, Bandung',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::sole();

        $this->assertSame('delivery', $order->pickup_method);
        $this->assertSame('25000.00', $order->total_price);
        $this->assertSame(3, $listing->fresh()->available_quantity);
    }

    public function test_create_form_offers_only_pickup_when_vendor_does_not_offer_delivery(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()->create();

        $response = $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->withSession([
                '_old_input' => ['pickup_method' => 'delivery'],
            ])
            ->get(route('orders.create', $listing))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame(
            1,
            $xpath->query('//select[@name="pickup_method"]/option')->length
        );

        $this->assertSame(
            'pickup',
            $xpath->query('//select[@name="pickup_method"]/option')->item(0)->getAttribute('value')
        );

        $response->assertSeeText('Delivery belum tersedia')
            ->assertDontSee('card-pickup-delivery', false)
            ->assertSee('function updateEstimatedTotal()', false);
    }

    public function test_create_form_offers_delivery_when_vendor_enables_it(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()->create();

        $listing->user->vendorProfile()->create([
            'offers_delivery' => true,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('orders.create', $listing))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame(
            2,
            $xpath->query('//select[@name="pickup_method"]/option')->length
        );

        $this->assertSame(
            'pickup',
            $xpath->query('//select[@name="pickup_method"]/option')->item(0)->getAttribute('value')
        );

        $this->assertSame(
            'delivery',
            $xpath->query('//select[@name="pickup_method"]/option')->item(1)->getAttribute('value')
        );
    }

    public function test_existing_delivery_order_still_displays_for_its_owner(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);

        $order = Order::factory()->create([
            'user_id' => $owner->id,
            'pickup_method' => 'delivery',
        ]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('Pengantaran oleh Vendor');

        $this->assertSame('delivery', $order->fresh()->pickup_method);
    }

    public function test_rejection_form_modal_and_notes_are_bound_to_each_listing(): void
    {
        $first = FoodListing::factory()->create();
        $second = FoodListing::factory()->create();

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.food-submissions.index'))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        foreach ([$first, $second] as $listing) {
            $form = $xpath->query('//*[@id="reject-form-'.$listing->id.'"]')->item(0);

            $this->assertSame(
                route('admin.food-submissions.reject', $listing),
                $form->getAttribute('action')
            );

            $this->assertSame(
                'reject-modal-'.$listing->id,
                $form->getAttribute('data-confirm-modal')
            );

            $this->assertFalse($form->hasAttribute('onsubmit'));

            $this->assertSame(
                1,
                $xpath->query('.//input[@name="_token"]', $form)->length
            );

            $modal = $xpath->query('//*[@id="reject-modal-'.$listing->id.'"]')->item(0);

            $this->assertStringContainsString($listing->name, $modal->textContent);

            $this->assertSame(
                'button',
                $xpath->query('.//*[@dusk="cancel-rejection-'.$listing->id.'"]', $modal)->item(0)->getAttribute('type')
            );
        }

        $this->assertSame('pending', $first->fresh()->approval_status);
        $this->assertSame('pending', $second->fresh()->approval_status);
    }

    public function test_rejection_validation_and_repeated_request_preserve_other_submission(): void
    {
        $first = FoodListing::factory()->create();
        $second = FoodListing::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.food-submissions.reject', $first), [
                'revision_notes' => '',
            ])
            ->assertSessionHasErrors('revision_notes');

        $this->assertSame('pending', $first->fresh()->approval_status);

        $this->post(route('admin.food-submissions.reject', $first), [
            'revision_notes' => 'Perjelas label makanan',
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->post(route('admin.food-submissions.reject', $first), [
            'revision_notes' => 'Jangan timpa catatan',
        ])
            ->assertSessionHas('error');

        $this->assertSame('Perjelas label makanan', $first->fresh()->revision_notes);
        $this->assertSame('pending', $second->fresh()->approval_status);
    }

    public function test_revision_panels_are_collapsed_scoped_and_only_created_when_notes_exist(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $a = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => 'Catatan satu <script>bad()</script>',
        ]);

        $b = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => 'Catatan dua',
        ]);

        $empty = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => null,
        ]);

        $blank = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => '   ',
        ]);

        $other = FoodListing::factory()->create([
            'approval_status' => 'rejected',
            'revision_notes' => 'Rahasia vendor lain',
        ]);

        $response = $this->actingAs($vendor)
            ->get(route('food-listings.index'))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        foreach ([$a, $b] as $listing) {
            $panel = $xpath->query('//*[@id="revision-notes-'.$listing->id.'"]')->item(0);

            $this->assertNotNull($panel);
            $this->assertStringNotContainsString('show', $panel->getAttribute('class'));
            $this->assertStringContainsString($listing->name, $panel->textContent);
            $this->assertStringContainsString($listing->revision_notes, $panel->textContent);

            $toggle = $xpath->query('//*[@dusk="revision-toggle-'.$listing->id.'"]')->item(0);

            $this->assertSame(
                '#revision-notes-'.$listing->id,
                $toggle->getAttribute('data-bs-target')
            );
        }

        $this->assertSame(
            0,
            $xpath->query('//*[@id="revision-notes-'.$empty->id.'"]')->length
        );

        $this->assertSame(
            0,
            $xpath->query('//*[@id="revision-notes-'.$blank->id.'"]')->length
        );

        $response->assertDontSee($other->revision_notes)
            ->assertDontSee('<script>bad()</script>', false)
            ->assertSee(route('food-listings.cancel', $a), false);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
