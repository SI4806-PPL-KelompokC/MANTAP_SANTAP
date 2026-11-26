<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public static function acceptedBoundaries(): array
    {
        $cases = [];
        foreach (['name' => 255, 'phone_number' => 30, 'address' => 2000, 'vendor_name' => 255, 'vendor_address' => 2000] as $field => $maximum) {
            foreach ([$maximum - 1, $maximum] as $length) {
                $cases[$field.' length '.$length] = [$field, $length];
            }
        }
        $cases['name minimum nonblank'] = ['name', 1];

        return $cases;
    }

    #[DataProvider('acceptedBoundaries')]
    public function test_profile_accepts_valid_boundary_without_truncation(string $field, int $length): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $value = str_repeat('x', $length);
        $this->actingAs($user)->patch('/profile', array_replace(['name' => 'Vendor Boundary'], [$field => $value]))
            ->assertRedirect('/profile')->assertSessionHasNoErrors();

        $record = str_starts_with($field, 'vendor_') ? $user->fresh()->vendorProfile : $user->fresh();
        $this->assertSame($value, $record->getAttribute($field));
        $this->get('/profile')->assertOk()->assertSeeText($value);
    }
}
