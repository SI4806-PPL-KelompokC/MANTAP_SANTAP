<?php

namespace Tests\Feature\Admin;

use App\Models\FoodListing;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VendorSubmissionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public static function submissionRoutes(): array
    {
        return [
            'general donation' => ['food-listings.store', 'donation'],
            'general discount' => ['food-listings.store', 'special_discount'],
            'discount offer' => ['vendor.special-discounts.store', 'special_discount'],
        ];
    }

    #[DataProvider('submissionRoutes')]
    public function test_vendor_submission_is_pending_and_visible_to_admin(string $route, string $mechanism): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $payload = [
            'name' => 'Pengajuan integrasi '.$route.' '.$mechanism,
            'description' => 'Makanan surplus layak konsumsi.',
            'category' => 'Makanan Berat',
            'initial_quantity' => 5,
            'pickup_location' => 'Lokasi pengambilan pengujian',
            'pickup_time_start' => '17:00',
            'pickup_time_end' => '20:00',
            'expiry_date' => now()->addDay()->toDateString(),
            'mechanism' => $mechanism,
        ];
        if ($mechanism === 'special_discount') {
            $payload['price'] = 12500;
            $payload['discount_percentage'] = 25;
        }

        $this->actingAs($vendor)->post(route($route), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();

        $listing = FoodListing::sole();
        $this->assertSame($vendor->id, $listing->user_id);
        $this->assertSame($mechanism, $listing->mechanism);
        $this->assertSame('pending', $listing->approval_status);
        $this->assertSame('pending', $listing->status);
        $this->assertSame(5, $listing->available_quantity);
        $this->assertSame($mechanism === 'donation' ? null : '12500.00', $listing->price);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.food-submissions.index'))
            ->assertOk()->assertSeeText($payload['name'])
            ->assertViewHas('foodListings', fn ($rows) => $rows->contains('id', $listing->id));
    }

    public static function roles(): array
    {
        return [['admin'], ['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('roles')]
    public function test_validation_navigation_is_available_only_for_admin(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        if ($role === 'admin') {
            $response->assertSee('dusk="admin-submissions-link"', false)
                ->assertSee('dusk="admin-submissions-dashboard-link"', false)
                ->assertSee(route('admin.food-submissions.index'), false);
        } else {
            $response->assertDontSee('dusk="admin-submissions-link"', false)
                ->assertDontSee('dusk="admin-submissions-dashboard-link"', false);
        }
    }

    public function test_admin_queue_shows_pending_submissions_from_all_vendors_only(): void
    {
        $first = FoodListing::factory()->create(['name' => 'Antrean vendor pertama']);
        $second = FoodListing::factory()->specialDiscount()->create(['name' => 'Antrean vendor kedua']);
        $approved = FoodListing::factory()->approved()->create();
        $rejected = FoodListing::factory()->create(['approval_status' => 'rejected']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.food-submissions.index'))->assertOk()
            ->assertSeeText($first->name)->assertSeeText($second->name)
            ->assertViewHas('foodListings', fn ($rows) => $rows->modelKeys() !== []
                && $rows->contains('id', $first->id)
                && $rows->contains('id', $second->id)
                && ! $rows->contains('id', $approved->id)
                && ! $rows->contains('id', $rejected->id));
    }

    public function test_admin_feedback_is_rendered_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['success', 'error'] as $key) {
            $message = 'Umpan balik pengujian '.$key;
            $response = $this->actingAs($admin)->withSession([$key => $message])
                ->get(route('admin.food-submissions.index'))->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), $message));
        }
    }

    public function test_discount_creation_button_has_one_plus_indicator(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'vendor']))
            ->get(route('vendor.special-discounts.index'))->assertOk();
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new DOMXPath($document);
        $button = $xpath->query('//*[@dusk="create-discount-button"]')->item(0);
        $this->assertNotNull($button);
        $this->assertSame('+ Buat Penawaran Diskon', preg_replace('/\s+/', ' ', trim($button->textContent)));
        $this->assertSame(0, $xpath->query('.//*[local-name()="svg"]', $button)->length);
        $this->assertSame(route('vendor.special-discounts.create'), $button->getAttribute('href'));
    }
}
