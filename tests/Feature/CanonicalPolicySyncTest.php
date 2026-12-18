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

    public function test_management_votes_required_is_the_configured_fixed_number(): void
    {
        // POLICY_MANAGEMENT_APPROVAL_VOTES=2 (config default): with a
        // four-member board the old percentage formula would have
        // required 3, the fixed value requires exactly 2.
        config(['app.policy_management_approval_votes' => 2]);

        $owner = $this->user('user');
        $sponsor = $this->user('sponsor');
        $assurance = $this->user('assurance');
        $board = [
            $this->user('management'),
            $this->user('management'),
            $this->user('management'),
            $this->user('management'),
        ];

        ['uuid' => $uuid] = $this->draftPolicy($owner);
        $this->postJson("/api/policies/{$uuid}/submit", ['sponsor_id' => $sponsor->id])->assertOk();

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/approve")->assertOk();

        Sanctum::actingAs($assurance);
        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($board[0]);
        $this->getJson("/api/policies/{$uuid}")
            ->assertOk()
            ->assertJsonPath('vote_counts.group_size', 4)
            ->assertJsonPath('vote_counts.required_votes', 2);

        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($board[1]);
        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'published');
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

    public function test_super_admin_can_create_users_in_bulk(): void
    {
        $superAdmin = $this->user('super-admin');
        $sponsorRole = $this->role('sponsor');
        $adminRole = $this->role('admin');
        $department = Department::create(['name' => 'Bulk Dept']);

        Sanctum::actingAs($superAdmin);

        $response = $this->postJson('/api/users/bulk', [
            'default_password' => 'bulk-default-123',
            'users' => [
                [
                    'name' => 'Bulk Sponsor',
                    'email' => 'bulk-sponsor@example.test',
                    'password' => 'bulk-pass-123',
                    'department_id' => $department->id,
                    'user_role_id' => $sponsorRole->id,
                ],
                ['name' => 'Bulk Plain', 'email' => 'bulk-plain@example.test'],
                [
                    'name' => 'Bulk Admin',
                    'email' => 'bulk-admin@example.test',
                    'user_role_id' => $adminRole->id,
                ],
            ],
        ])->assertCreated()->assertJsonPath('created', 3);

        $this->assertSame(3, count($response->json('users')));

        $sponsor = User::where('email', 'bulk-sponsor@example.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('bulk-pass-123', $sponsor->password));
        $this->assertSame($sponsorRole->id, $sponsor->user_role_id);
        $this->assertSame($department->id, $sponsor->department_id);

        $plain = User::where('email', 'bulk-plain@example.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('bulk-default-123', $plain->password));
        $this->assertSame('user', $plain->userRole->name);

        $admin = User::where('email', 'bulk-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->userRole->name);
    }

    public function test_admin_cannot_create_users_in_bulk(): void
    {
        Sanctum::actingAs($this->user('admin'));

        $this->postJson('/api/users/bulk', [
            'users' => [['name' => 'Nope', 'email' => 'bulk-nope@example.test']],
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'bulk-nope@example.test']);
    }

    public function test_bulk_creation_rejects_duplicate_emails_without_creating_any(): void
    {
        Sanctum::actingAs($this->user('super-admin'));

        $this->postJson('/api/users/bulk', [
            'users' => [
                ['name' => 'First', 'email' => 'bulk-dup@example.test'],
                ['name' => 'Unique', 'email' => 'bulk-unique@example.test'],
                ['name' => 'Duplicate', 'email' => 'BULK-DUP@example.test'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('users.2.email');

        $this->assertDatabaseMissing('users', ['email' => 'bulk-dup@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'bulk-unique@example.test']);
    }

    public function test_policy_types_crud_and_assignment_like_categories(): void
    {
        $assurance = $this->user('assurance');
        Sanctum::actingAs($assurance);

        $created = $this->postJson('/api/policy-types', [
            'name' => 'Regulatory',
            'description' => 'Required by law.',
        ])->assertCreated()->assertJsonPath('slug', 'regulatory');

        $typeId = $created->json('id');

        Sanctum::actingAs($this->user('user'));
        $this->postJson('/api/policy-types', ['name' => 'Blocked Type'])
            ->assertForbidden();

        Sanctum::actingAs($this->user('admin'));
        $this->putJson("/api/policy-types/{$typeId}", [
            'name' => 'Regulatory Updated',
            'description' => 'Updated description.',
        ])->assertOk()->assertJsonPath('name', 'Regulatory Updated');

        // A policy author can attach the type when creating a policy.
        $owner = $this->user('user');
        Sanctum::actingAs($owner);
        $policy = $this->postJson('/api/policies', [
            'title' => 'Typed Policy',
            'policy_type_id' => $typeId,
        ])->assertCreated()
            ->assertJsonPath('policy_type_id', $typeId)
            ->assertJsonPath('policy_type.name', 'Regulatory Updated');

        // Types in use cannot be deleted.
        Sanctum::actingAs($assurance);
        $this->deleteJson("/api/policy-types/{$typeId}")->assertStatus(409);

        $this->getJson('/api/policy-types')->assertOk()->assertJsonCount(1);
        $this->assertNotNull($policy->json('uuid'));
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
