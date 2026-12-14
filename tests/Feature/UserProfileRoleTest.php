<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserProfileRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_profile_returns_the_exact_user_role_and_not_the_generic_user_role(): void
    {
        $defaultRole = UserRole::firstOrCreate(['name' => 'user'], ['is_admin' => false]);
        $assuranceRole = UserRole::firstOrCreate(['name' => 'assurance'], ['is_admin' => false]);

        $user = User::factory()->create(['user_role_id' => $assuranceRole->id]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/users/profile');

        $response->assertOk()
            ->assertJsonPath('user_role.id', $assuranceRole->id)
            ->assertJsonPath('user_role.name', 'assurance');

        $this->assertNotSame($defaultRole->id, $response->json('user_role.id'));
    }

    public function test_profile_returns_the_admin_role_for_an_admin(): void
    {
        UserRole::firstOrCreate(['name' => 'user'], ['is_admin' => false]);
        $adminRole = UserRole::firstOrCreate(['name' => 'admin'], ['is_admin' => true]);

        $admin = User::factory()->create(['user_role_id' => $adminRole->id]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/users/profile')
            ->assertOk()
            ->assertJsonPath('user_role.name', 'admin');
    }
}
