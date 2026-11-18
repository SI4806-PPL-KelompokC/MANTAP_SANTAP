<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SprintOneUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_dashboard_summarizes_only_own_listings(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Makanan milik sendiri']);
        FoodListing::factory()->approved()->specialDiscount()->create(['user_id' => $vendor->id]);
        FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => 'rejected']);
        $other = FoodListing::factory()->create(['name' => 'Rahasia vendor lain']);

        $this->actingAs($vendor)->get(route('dashboard'))->assertOk()
            ->assertViewHas('summary', ['total' => 3, 'pending' => 1, 'active' => 1, 'rejected' => 1])
            ->assertSeeText('Makanan milik sendiri')->assertDontSeeText($other->name)
            ->assertSee(route('food-listings.index'), false)
            ->assertSee(route('food-listings.create'), false);
    }

    public function test_admin_dashboard_shows_pending_submissions_across_vendors(): void
    {
        $first = FoodListing::factory()->create();
        $second = FoodListing::factory()->specialDiscount()->create();
        $approved = FoodListing::factory()->approved()->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('dashboard'))
            ->assertOk()->assertViewHas('summary', ['pending' => 2])
            ->assertViewHas('recentListings', fn ($rows) => $rows->contains('id', $first->id)
                && $rows->contains('id', $second->id) && ! $rows->contains('id', $approved->id))
            ->assertSee(route('admin.food-submissions.index'), false);
    }

    public static function accountRoles(): array
    {
        return [['admin'], ['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('accountRoles')]
    public function test_account_actions_are_in_one_dropdown_and_vendor_navigation_is_consolidated(string $role): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('dashboard'))->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertSame(1, $xpath->query('//nav//*[@dusk="account-menu-toggle"]')->length);
        $this->assertSame(1, $xpath->query('//nav//ul[contains(@class,"dropdown-menu")]//*[@dusk="profile-link"]')->length);
        $this->assertSame(1, $xpath->query('//nav//ul[contains(@class,"dropdown-menu")]//form[@method="POST"]//*[@dusk="logout"]')->length);
        $this->assertSame(1, $xpath->query('//nav//*[@dusk="profile-link"]')->length);
        $this->assertSame(0, $xpath->query('//nav//span[contains(@class,"badge")]')->length);
        if ($role === 'vendor') {
            $response->assertSee('dusk="my-foods-link"', false)->assertSee('dusk="add-food-link"', false)
                ->assertDontSee('dusk="vendor-discounts-link"', false);
        }
        if (in_array($role, ['customer', 'relawan'], true)) {
            $response->assertViewHas('summary', [])->assertViewHas('recentListings', fn ($rows) => $rows->isEmpty());
        }
    }

    public function test_empty_dashboards_are_readable(): void
    {
        foreach (['admin', 'vendor'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('dashboard'))
                ->assertOk()->assertSeeText($role === 'admin'
                    ? 'Tidak ada pengajuan yang menunggu validasi.'
                    : 'Belum ada makanan. Mulai dengan menambahkan pengajuan pertama Anda.');
        }
    }

    public static function filters(): array
    {
        return [
            'mechanism' => [['mechanism' => 'special_discount'], ['mechanism' => 'special_discount']],
            'status' => [['status' => 'cancelled'], ['status' => 'cancelled']],
            'approval' => [['approval_status' => 'rejected'], ['approval_status' => 'rejected']],
            'combined' => [['mechanism' => 'donation', 'status' => 'pending', 'approval_status' => 'pending'],
                ['mechanism' => 'donation', 'status' => 'pending', 'approval_status' => 'pending']],
        ];
    }

    #[DataProvider('filters')]
    public function test_vendor_filters_preserve_ownership(array $filters, array $matching): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $match = FoodListing::factory()->create(['user_id' => $vendor->id] + $matching);
        FoodListing::factory()->create($matching);
        FoodListing::factory()->create(['user_id' => $vendor->id, 'mechanism' => 'donation',
            'status' => 'completed', 'approval_status' => 'approved']);

        $this->actingAs($vendor)->get(route('food-listings.index', $filters + ['user_id' => 999]))
            ->assertOk()->assertViewHas('listings', fn ($rows) => $rows->total() === 1
                && $rows->first()->id === $match->id);
    }

    public function test_vendor_can_list_both_mechanisms_with_existing_actions_and_revision_notes(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $pending = FoodListing::factory()->create(['user_id' => $vendor->id]);
        $discount = FoodListing::factory()->approved()->specialDiscount()->create(['user_id' => $vendor->id]);
        $cancelled = FoodListing::factory()->specialDiscount()->create(['user_id' => $vendor->id, 'status' => 'cancelled']);
        FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => 'rejected',
            'revision_notes' => 'Perjelas foto pengajuan']);

        $response = $this->actingAs($vendor)->get(route('food-listings.index'))->assertOk()
            ->assertSee(route('food-listings.edit', $pending), false)
            ->assertSee(route('food-listings.cancel', $pending), false)
            ->assertSee(route('vendor.special-discounts.edit', $discount), false)
            ->assertSee(route('vendor.special-discounts.toggle-status', $cancelled), false)
            ->assertSeeText('Perjelas foto pengajuan')->assertSeeText('Foto belum tersedia');
        $response->assertViewHas('listings', fn ($rows) => $rows->total() === 4);
        foreach (['index', 'create', 'store', 'edit', 'update', 'toggle-status'] as $name) {
            $this->assertTrue(Route::has('vendor.special-discounts.'.$name));
        }
    }

    public function test_filters_persist_on_pagination_and_empty_results_explain_filter(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        FoodListing::factory()->count(11)->create(['user_id' => $vendor->id, 'mechanism' => 'donation']);
        $this->actingAs($vendor)->get(route('food-listings.index', ['mechanism' => 'donation']))
            ->assertOk()->assertSee('mechanism=donation', false)
            ->assertViewHas('listings', fn ($rows) => $rows->hasMorePages());
        $this->get(route('food-listings.index', ['mechanism' => 'special_discount']))
            ->assertOk()->assertSeeText('Tidak ada makanan sesuai filter');
    }

    public static function invalidFilters(): array
    {
        return [[['mechanism' => 'other']], [['status' => 'approved']],
            [['approval_status' => 'active']], [['mechanism' => ['donation']]]];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(array $filters): void
    {
        $this->actingAs(User::factory()->create(['role' => 'vendor']))
            ->getJson(route('food-listings.index', $filters))->assertUnprocessable();
    }

    public function test_admin_sees_vendor_business_contact_and_food_photo_without_sensitive_account_fields(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('food-listings/review.jpg', 'test image');
        $vendor = User::factory()->create(['role' => 'vendor', 'phone_number' => '081234567890',
            'address' => 'Alamat pribadi tidak perlu ditampilkan']);
        $vendor->vendorProfile()->create(['vendor_name' => 'Usaha <script>alert(1)</script>', 'vendor_address' => 'Jalan Usaha 123']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'photo' => 'food-listings/review.jpg']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.food-submissions.index'))->assertOk()
            ->assertSee($vendor->email)->assertSeeText($vendor->phone_number)
            ->assertSee('Usaha &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSeeText('Jalan Usaha 123')->assertSee(asset('storage/food-listings/review.jpg'), false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee($vendor->password, false)->assertDontSee($vendor->remember_token, false)
            ->assertDontSeeText($vendor->address)
            ->assertSeeText('bukan bukti verifikasi legalitas usaha');
        $this->assertTrue($response->viewData('foodListings')->first()->user->relationLoaded('vendorProfile'));
        $this->actingAs($vendor)->get(route('food-listings.index'))->assertOk()
            ->assertSee(asset('storage/food-listings/review.jpg'), false);
        $this->actingAs(User::factory()->create(['role' => 'vendor']))
            ->get(route('food-listings.index'))->assertOk()->assertDontSee($listing->name);
    }

    public function test_missing_photo_and_business_profile_render_safe_fallbacks(): void
    {
        Storage::fake('public');
        $listing = FoodListing::factory()->create(['photo' => 'food-listings/missing.jpg']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.food-submissions.index'))->assertOk()
            ->assertSeeText('Foto belum tersedia')->assertSeeText('Belum diisi')
            ->assertDontSee(asset('storage/food-listings/missing.jpg'), false);
        $this->assertNull($listing->user->vendorProfile);
    }

    #[DataProvider('nonAdminRoles')]
    public function test_vendor_business_review_is_not_accessible_to_other_roles(string $role): void
    {
        FoodListing::factory()->create();
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('admin.food-submissions.index'))->assertForbidden();
    }

    public static function nonAdminRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('decisions')]
    public function test_admin_approve_and_reject_still_preserve_stock(string $action): void
    {
        $listing = FoodListing::factory()->create(['initial_quantity' => 5, 'available_quantity' => 5]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.food-submissions.'.$action, $listing), ['revision_notes' => 'Foto perlu diperjelas'])
            ->assertRedirect(route('admin.food-submissions.index'))->assertSessionHasNoErrors();
        $listing->refresh();
        $this->assertSame($action === 'approve' ? 'approved' : 'rejected', $listing->approval_status);
        $this->assertSame($action === 'approve' ? 'active' : 'pending', $listing->status);
        $this->assertSame(5, $listing->available_quantity);
        if ($action === 'reject') {
            $this->assertSame('Foto perlu diperjelas', $listing->revision_notes);
        }
    }

    public static function decisions(): array
    {
        return [['approve'], ['reject']];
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
