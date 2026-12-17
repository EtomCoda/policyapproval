<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuperAdminRulesTest extends TestCase
{
    use RefreshDatabase;

    private UserRole $userRole;

    private UserRole $adminRole;

    private UserRole $superAdminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $this->userRole = UserRole::firstOrCreate(['name' => 'user'], ['is_admin' => false]);
        $this->adminRole = UserRole::firstOrCreate(['name' => 'admin'], ['is_admin' => true]);
        $this->superAdminRole = UserRole::firstOrCreate(['name' => 'super-admin'], ['is_admin' => true]);
    }

    private function userWithRole(UserRole $role): User
    {
        return User::factory()->create(['user_role_id' => $role->id]);
    }

    public function test_admin_cannot_create_an_admin_user(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));

        $this->postJson('/api/users', [
            'name' => 'New Admin',
            'email' => 'new-admin@example.test',
            'password' => 'password123',
            'user_role_id' => $this->adminRole->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.test']);
    }

    public function test_super_admin_can_create_an_admin_user(): void
    {
        Sanctum::actingAs($this->userWithRole($this->superAdminRole));

        $this->postJson('/api/users', [
            'name' => 'New Admin',
            'email' => 'new-admin@example.test',
            'password' => 'password123',
            'user_role_id' => $this->adminRole->id,
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'new-admin@example.test',
            'user_role_id' => $this->adminRole->id,
        ]);
    }

    public function test_admin_can_still_create_and_update_a_regular_user(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));

        $created = $this->postJson('/api/users', [
            'name' => 'Regular User',
            'email' => 'regular@example.test',
            'password' => 'password123',
        ])->assertCreated();

        $this->putJson('/api/users/' . $created->json('id'), ['name' => 'Renamed User'])
            ->assertOk()
            ->assertJsonPath('name', 'Renamed User');
    }

    public function test_admin_cannot_update_an_admin_account(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));
        $otherAdmin = $this->userWithRole($this->adminRole);

        $this->putJson('/api/users/' . $otherAdmin->id, ['name' => 'Changed'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id, 'name' => 'Changed']);
    }

    public function test_super_admin_can_update_an_admin_account(): void
    {
        Sanctum::actingAs($this->userWithRole($this->superAdminRole));
        $admin = $this->userWithRole($this->adminRole);

        $this->putJson('/api/users/' . $admin->id, ['name' => 'Changed'])
            ->assertOk()
            ->assertJsonPath('name', 'Changed');
    }

    public function test_admin_cannot_give_a_user_the_super_admin_role(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));
        $user = $this->userWithRole($this->userRole);

        $this->putJson('/api/users/' . $user->id, ['user_role_id' => $this->superAdminRole->id])
            ->assertForbidden();

        $this->assertSame($this->userRole->id, $user->fresh()->user_role_id);
    }

    public function test_super_admin_can_give_a_user_the_admin_role(): void
    {
        Sanctum::actingAs($this->userWithRole($this->superAdminRole));
        $user = $this->userWithRole($this->userRole);

        $this->putJson('/api/users/' . $user->id, ['user_role_id' => $this->adminRole->id])
            ->assertOk();

        $this->assertSame($this->adminRole->id, $user->fresh()->user_role_id);
    }

    public function test_admin_cannot_delete_an_admin_account(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));
        $otherAdmin = $this->userWithRole($this->adminRole);

        $this->deleteJson('/api/users/' . $otherAdmin->id)->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_super_admin_can_delete_an_admin_account(): void
    {
        Sanctum::actingAs($this->userWithRole($this->superAdminRole));
        $admin = $this->userWithRole($this->adminRole);

        $this->deleteJson('/api/users/' . $admin->id)->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
    }

    public function test_admin_can_list_roles_but_cannot_change_them(): void
    {
        Sanctum::actingAs($this->userWithRole($this->adminRole));

        $this->getJson('/api/users/roles')->assertOk();

        $this->postJson('/api/users/roles', [
            'name' => 'auditor',
            'is_admin' => false,
        ])->assertForbidden();

        $this->putJson('/api/users/roles/' . $this->userRole->id, [
            'name' => 'member',
        ])->assertForbidden();

        $this->deleteJson('/api/users/roles/' . $this->userRole->id)->assertForbidden();

        $this->assertDatabaseHas('user_roles', ['name' => 'user']);
    }

    public function test_super_admin_can_create_and_change_roles(): void
    {
        Sanctum::actingAs($this->userWithRole($this->superAdminRole));

        $created = $this->postJson('/api/users/roles', [
            'name' => 'auditor',
            'is_admin' => false,
        ])->assertCreated();

        $this->putJson('/api/users/roles/' . $created->json('id'), [
            'name' => 'auditor-general',
        ])->assertOk();

        $this->deleteJson('/api/users/roles/' . $created->json('id'))->assertNoContent();

        $this->assertDatabaseMissing('user_roles', ['name' => 'auditor-general']);
    }
}
