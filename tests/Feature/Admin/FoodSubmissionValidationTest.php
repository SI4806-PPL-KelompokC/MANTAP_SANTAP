<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodSubmissionValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_food_submission_list(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.food-submissions.index'));

        $response->assertOk();
        $response->assertSee('Validasi Pengajuan Makanan');
        $response->assertSee('Daftar Pengajuan');
    }

    public function test_guest_cannot_view_food_submission_list(): void
    {
        $response = $this->get(route('admin.food-submissions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_view_food_submission_list(): void
    {
        foreach (['vendor', 'customer', 'relawan'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
            ]);

            $response = $this->actingAs($user)
                ->get(route('admin.food-submissions.index'));

            $response->assertForbidden();
        }
    }
}