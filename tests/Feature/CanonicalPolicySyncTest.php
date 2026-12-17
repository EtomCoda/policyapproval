<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\PolicyCategory;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\PolicyStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CanonicalPolicySyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Notification::fake();
        $this->seed(PolicyStatusSeeder::class);
    }

    private function role(string $name): UserRole
    {
        return UserRole::firstOrCreate(
            ['name' => $name],
            ['is_admin' => in_array($name, ['admin', 'super-admin'], true)]
        );
    }

    private function user(string $role, ?int $departmentId = null): User
    {
        return User::factory()->create([
            'user_role_id' => $this->role($role)->id,
            'department_id' => $departmentId,
        ]);
    }

    private function draftPolicy(User $owner, string $title = 'Sync Policy'): array
    {
        Sanctum::actingAs($owner);

        $response = $this->postJson('/api/policies', [
            'title' => $title,
            'summary' => 'Summary',
            'content' => 'Content',
        ])->assertCreated();

        return ['uuid' => $response->json('uuid')];
    }

    public function test_only_user_role_can_create_policies(): void
    {
        foreach (['sponsor', 'assurance', 'management', 'admin', 'super-admin'] as $role) {
            Sanctum::actingAs($this->user($role));

            $this->postJson('/api/policies', ['title' => 'Nope'])
                ->assertForbidden();
        }

        Sanctum::actingAs($this->user('user'));

        $this->postJson('/api/policies', ['title' => 'Allowed'])
            ->assertCreated()
            ->assertJsonPath('status.slug', 'draft');
    }

    public function test_rejected_policy_can_be_revised_and_resubmitted_by_owner(): void
    {
        $owner = $this->user('user');
        $sponsor = $this->user('sponsor');
        ['uuid' => $uuid] = $this->draftPolicy($owner);

        $this->postJson("/api/policies/{$uuid}/submit", ['sponsor_id' => $sponsor->id])
            ->assertOk()
            ->assertJsonPath('status.slug', 'sponsor_review');

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/reject", ['comments' => 'Not ready.'])
            ->assertOk()
            ->assertJsonPath('status.slug', 'rejected');

        Sanctum::actingAs($owner);
        $this->putJson("/api/policies/{$uuid}", ['title' => 'Sync Policy v2'])
            ->assertOk()
            ->assertJsonPath('title', 'Sync Policy v2');

        $this->postJson("/api/policies/{$uuid}/submit", ['sponsor_id' => $sponsor->id])
            ->assertOk()
            ->assertJsonPath('status.slug', 'sponsor_review');
    }

    public function test_resource_exposes_actions_and_vote_counts(): void
    {
        $department = Department::create(['name' => 'Sync Dept']);
        $owner = $this->user('user', $department->id);
        $sponsor = $this->user('sponsor', $department->id);
        $otherSponsor = $this->user('sponsor', $department->id);
        $a1 = $this->user('assurance');
        $a2 = $this->user('assurance');
        $this->user('assurance');

        Sanctum::actingAs($owner);
        $uuid = $this->postJson('/api/policies', [
            'title' => 'Sync Policy',
            'summary' => 'Summary',
            'content' => 'Content',
            'department_id' => $department->id,
        ])->assertCreated()->json('uuid');
        $this->postJson("/api/policies/{$uuid}/submit", ['sponsor_id' => $sponsor->id])->assertOk();

        Sanctum::actingAs($sponsor);
        $this->getJson("/api/policies/{$uuid}")
            ->assertOk()
            ->assertJsonPath('current_stage', 'sponsor_review')
            ->assertJsonPath('actions.can_approve', true);

        Sanctum::actingAs($otherSponsor);
        $this->getJson("/api/policies/{$uuid}")
            ->assertOk()
            ->assertJsonPath('actions.can_approve', false);

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/approve")->assertOk();

        // Assurance decides with a single approval regardless of group
        // size (3 members exist here).
        Sanctum::actingAs($a1);
        $this->getJson("/api/policies/{$uuid}")
            ->assertOk()
            ->assertJsonPath('vote_counts.required_votes', 1)
            ->assertJsonPath('vote_counts.approvals', 0)
            ->assertJsonPath('actions.can_approve', true);

        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        // The stage has moved on: the deciding assurance member keeps
        // read access via their recorded vote, but can no longer act;
        // an assurance member who did not decide loses visibility.
        $this->getJson("/api/policies/{$uuid}")
            ->assertOk()
            ->assertJsonPath('current_stage', 'management_review')
            ->assertJsonPath('actions.can_approve', false);

        Sanctum::actingAs($a2);
        $this->getJson("/api/policies/{$uuid}")->assertForbidden();

        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertForbidden();
    }

    public function test_sponsor_review_scope_lists_only_assigned_policies(): void
    {
        $owner = $this->user('user');
        $sponsor = $this->user('sponsor');
        $otherSponsor = $this->user('sponsor');

        ['uuid' => $uuid] = $this->draftPolicy($owner);
        $this->postJson("/api/policies/{$uuid}/submit", ['sponsor_id' => $sponsor->id])->assertOk();

        Sanctum::actingAs($sponsor);
        $titles = collect($this->getJson('/api/policies?scope=review')->json('data'))->pluck('title');
        $this->assertContains('Sync Policy', $titles);

        Sanctum::actingAs($otherSponsor);
        $titles = collect($this->getJson('/api/policies?scope=review')->json('data'))->pluck('title');
        $this->assertNotContains('Sync Policy', $titles);
    }

    public function test_register_assigns_user_role_by_default(): void
    {
        $this->role('user');

        $this->postJson('/api/auth/register', [
            'name' => 'New Author',
            'email' => 'new-author@example.test',
            'password' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('user_role.name', 'user');

        $this->assertDatabaseHas('users', ['email' => 'new-author@example.test']);
    }

    public function test_categories_crud_and_department_mutation_gating(): void
    {
        $assurance = $this->user('assurance');
        Sanctum::actingAs($assurance);

        $this->postJson('/api/categories', ['name' => 'Finance Policies'])
            ->assertCreated()
            ->assertJsonPath('slug', 'finance-policies');

        $this->postJson('/api/departments', ['name' => 'Legal'])
            ->assertForbidden();

        Sanctum::actingAs($this->user('user'));
        $this->postJson('/api/categories', ['name' => 'Blocked'])
            ->assertForbidden();

        Sanctum::actingAs($this->user('admin'));
        $this->postJson('/api/departments', ['name' => 'Legal'])
            ->assertCreated();

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1);
        $this->assertTrue(PolicyCategory::where('slug', 'finance-policies')->exists());
        $this->assertTrue(Department::where('name', 'Legal')->exists());
    }

    public function test_attachment_download_supports_inline_viewing(): void
    {
        \Illuminate\Support\Facades\Storage::fake('private');

        $owner = $this->user('user');
        ['uuid' => $uuid] = $this->draftPolicy($owner);

        Sanctum::actingAs($owner);
        $upload = $this->postJson("/api/policies/{$uuid}/attachments", [
            'file' => \Illuminate\Http\UploadedFile::fake()->create('policy.pdf', 12, 'application/pdf'),
        ])->assertCreated();
        $attachmentId = $upload->json('id');

        $inline = $this->get("/api/policies/{$uuid}/attachments/{$attachmentId}/download?inline=1");
        $inline->assertOk();
        $this->assertStringContainsString('inline', $inline->headers->get('Content-Disposition') ?? '');

        $download = $this->get("/api/policies/{$uuid}/attachments/{$attachmentId}/download");
        $download->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition') ?? '');
    }

    public function test_system_roles_cannot_be_renamed_or_deleted(): void
    {
        $superAdmin = $this->user('super-admin');
        $sponsorRole = $this->role('sponsor');

        Sanctum::actingAs($superAdmin);

        $this->putJson('/api/users/roles/' . $sponsorRole->id, [
            'name' => 'renamed-sponsor',
            'is_admin' => false,
        ])->assertUnprocessable();

        $this->deleteJson('/api/users/roles/' . $sponsorRole->id)
            ->assertUnprocessable();

        $this->assertDatabaseHas('user_roles', ['id' => $sponsorRole->id, 'name' => 'sponsor']);
    }
}
