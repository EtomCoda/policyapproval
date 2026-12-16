<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Policy;
use App\Models\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PolicyVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_owner_sees_only_their_own_policies(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $owner = $this->user('user', $finance->id);
        $colleague = $this->user('user', $finance->id);
        $other = $this->user('user', $hr->id);

        $own = $this->makePolicy($owner, $finance->id, 'draft', 'Own Draft');
        $deptSubmitted = $this->makePolicy($colleague, $finance->id, 'submitted', 'Dept Submitted');
        $deptDraft = $this->makePolicy($colleague, $finance->id, 'draft', 'Dept Draft');
        $otherDept = $this->makePolicy($other, $hr->id, 'submitted', 'Other Dept');

        Sanctum::actingAs($owner);

        $this->assertSame(['Own Draft'], $this->listTitles());
        $this->getJson("/api/policies/{$own->uuid}")->assertOk();
        $this->getJson("/api/policies/{$deptSubmitted->uuid}")->assertForbidden();
        $this->getJson("/api/policies/{$deptDraft->uuid}")->assertForbidden();
        $this->getJson("/api/policies/{$otherDept->uuid}")->assertForbidden();
    }

    public function test_users_with_no_department_cannot_see_each_others_policies(): void
    {
        $owner = $this->user('user', null);
        $stranger = $this->user('user', null);

        $policy = $this->makePolicy($owner, null, 'draft', 'No Dept Policy');

        Sanctum::actingAs($stranger);

        $this->assertSame([], $this->listTitles());
        $this->getJson("/api/policies/{$policy->uuid}")->assertForbidden();

        Sanctum::actingAs($owner);

        $this->assertSame(['No Dept Policy'], $this->listTitles());
    }

    public function test_sponsor_sees_department_policies_in_the_approval_chain_and_assigned_reviews(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $sponsor = $this->user('sponsor', $finance->id);
        $financeOwner = $this->user('user', $finance->id);
        $otherOwner = $this->user('user', $hr->id);

        $this->makePolicy($financeOwner, $finance->id, 'draft', 'Dept Draft');
        $this->makePolicy($financeOwner, $finance->id, 'revision_requested', 'Dept Revision');
        $this->makePolicy($financeOwner, $finance->id, 'submitted', 'Dept Submitted');
        $this->makePolicy($financeOwner, $finance->id, 'published', 'Dept Published');
        $this->makePolicy($otherOwner, $hr->id, 'submitted', 'Other Dept Submitted');
        $this->makePolicy($otherOwner, $hr->id, 'sponsor_review', 'Assigned Sponsor Review', $sponsor->id);
        $this->makePolicy($sponsor, $hr->id, 'draft', 'Sponsor Own Draft');

        Sanctum::actingAs($sponsor);

        $this->assertSame([
            'Assigned Sponsor Review',
            'Dept Published',
            'Dept Submitted',
            'Sponsor Own Draft',
        ], $this->listTitles());
    }

    public function test_assurance_sees_only_policies_at_the_assurance_stage(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $assurance = $this->user('assurance', $finance->id);
        $owner = $this->user('user', $hr->id);

        $this->makePolicy($owner, $hr->id, 'draft', 'Draft');
        $this->makePolicy($owner, $hr->id, 'sponsor_review', 'Sponsor Review');
        $stage = $this->makePolicy($owner, $hr->id, 'assurance_compliance_review', 'Assurance Stage');
        $this->makePolicy($owner, $hr->id, 'management_review', 'Management Review');
        $this->makePolicy($owner, $hr->id, 'published', 'Published');

        Sanctum::actingAs($assurance);

        $this->assertSame(['Assurance Stage'], $this->listTitles());
        $this->getJson("/api/policies/{$stage->uuid}")->assertOk();
        $this->getJson("/api/policies/{$this->policyUuid('Draft')}")->assertForbidden();
    }

    public function test_management_sees_only_policies_at_the_management_stage_or_approved(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $management = $this->user('management', $finance->id);
        $owner = $this->user('user', $hr->id);

        $this->makePolicy($owner, $hr->id, 'draft', 'Draft');
        $this->makePolicy($owner, $hr->id, 'assurance_compliance_review', 'Assurance Stage');
        $this->makePolicy($owner, $hr->id, 'management_review', 'Management Stage');
        $this->makePolicy($owner, $hr->id, 'approved', 'Approved');
        $this->makePolicy($owner, $hr->id, 'published', 'Published');

        Sanctum::actingAs($management);

        $this->assertSame(['Approved', 'Management Stage'], $this->listTitles());
    }

    public function test_admin_sees_all_policies(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $admin = $this->user('admin', $finance->id);
        $owner = $this->user('user', $hr->id);

        $this->makePolicy($owner, $hr->id, 'draft', 'Draft');
        $this->makePolicy($owner, $hr->id, 'published', 'Published');

        Sanctum::actingAs($admin);

        $this->assertSame(['Draft', 'Published'], $this->listTitles());
    }

    public function test_scope_filters_restrict_the_visible_list(): void
    {
        $finance = Department::create(['name' => 'Finance']);
        $hr = Department::create(['name' => 'Human Resources']);

        $sponsor = $this->user('sponsor', $finance->id);
        $management = $this->user('management', $finance->id);
        $financeOwner = $this->user('user', $finance->id);
        $otherOwner = $this->user('user', $hr->id);

        $this->makePolicy($sponsor, $hr->id, 'draft', 'Sponsor Own Draft');
        $this->makePolicy($financeOwner, $finance->id, 'draft', 'Dept Draft');
        $this->makePolicy($financeOwner, $finance->id, 'submitted', 'Dept Submitted');
        $this->makePolicy($otherOwner, $hr->id, 'management_review', 'Management Stage');
        $this->makePolicy($otherOwner, $hr->id, 'approved', 'Approved');
        $this->makePolicy($management, $hr->id, 'draft', 'Management Own Draft');

        Sanctum::actingAs($sponsor);
        $this->assertSame(['Sponsor Own Draft'], $this->listTitles(['scope' => 'mine']));
        $this->assertSame(['Dept Submitted'], $this->listTitles(['scope' => 'department']));
        $this->assertSame([], $this->listTitles(['scope' => 'review']));
        $this->getJson('/api/policies?scope=all')->assertUnprocessable();

        Sanctum::actingAs($management);
        $this->assertSame(['Approved', 'Management Stage'], $this->listTitles(['scope' => 'review']));

        $noDeptUser = $this->user('sponsor', null);
        Sanctum::actingAs($noDeptUser);
        $this->assertSame([], $this->listTitles(['scope' => 'department']));
    }

    private function user(string $roleName, ?int $departmentId): User
    {
        $role = UserRole::firstOrCreate(
            ['name' => $roleName],
            ['is_admin' => in_array($roleName, ['admin', 'super-admin'], true)]
        );

        return User::factory()->create([
            'user_role_id' => $role->id,
            'department_id' => $departmentId,
        ]);
    }

    private function statusRow(string $slug): PolicyStatus
    {
        return PolicyStatus::firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->headline()->toString()]
        );
    }

    private function makePolicy(
        User $owner,
        ?int $departmentId,
        string $statusSlug,
        string $title,
        ?int $sponsorId = null
    ): Policy {
        $policy = Policy::create([
            'title' => $title,
            'owner_id' => $owner->id,
            'department_id' => $departmentId,
            'status_id' => $this->statusRow($statusSlug)->id,
        ]);

        if ($sponsorId !== null) {
            PolicyVersion::create([
                'policy_id' => $policy->id,
                'version_number' => 1,
                'title' => $title,
                'sponsor_id' => $sponsorId,
                'submitted_at' => now(),
            ]);
        }

        return $policy;
    }

    private function policyUuid(string $title): string
    {
        return Policy::where('title', $title)->value('uuid');
    }

    private function listTitles(array $query = []): array
    {
        $url = '/api/policies' . ($query ? '?' . http_build_query($query) : '');

        $titles = array_column(
            $this->getJson($url)->assertOk()->json('data'),
            'title'
        );

        sort($titles);

        return $titles;
    }
}
