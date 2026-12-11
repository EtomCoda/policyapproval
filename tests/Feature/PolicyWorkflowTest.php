<?php

namespace Tests\Feature;

use App\Models\PolicyStatus;
use App\Models\PolicyReviewerGroup;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PolicyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_policy_requires_sponsor_compliance_and_management_approval(): void
    {
        $ownerRole = UserRole::create(['name' => 'user', 'is_admin' => false]);
        $reviewerRole = UserRole::create(['name' => 'support1', 'is_admin' => false]);
        $executiveRole = UserRole::create(['name' => 'executive', 'is_admin' => true]);

        $owner = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $reviewer = User::factory()->create(['user_role_id' => $reviewerRole->id]);
        $unassignedSponsor = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $complianceReviewer = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $assuranceReviewerTwo = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $assuranceReviewerThree = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $executive = User::factory()->create(['user_role_id' => $executiveRole->id]);
        $boardMemberTwo = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $boardMemberThree = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $boardMemberFour = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $boardMemberFive = User::factory()->create(['user_role_id' => $ownerRole->id]);

        $assuranceGroup = PolicyReviewerGroup::create([
            'name' => 'Assurance Reviewers',
            'slug' => 'assurance',
        ]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $managementGroup = PolicyReviewerGroup::create([
            'name' => 'Management Board',
            'slug' => 'management',
        ]);
        $sponsorGroup->members()->attach([$reviewer->id, $unassignedSponsor->id]);
        $assuranceGroup->members()->attach([
            $complianceReviewer->id,
            $assuranceReviewerTwo->id,
            $assuranceReviewerThree->id,
        ]);
        $managementGroup->members()->attach([
            $executive->id,
            $boardMemberTwo->id,
            $boardMemberThree->id,
            $boardMemberFour->id,
            $boardMemberFive->id,
        ]);

        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);
        $expectedReviewDate = now()->addDays(config('app.policy_review_interval_days'))->toDateString();

        $createResponse = $this->postJson('/api/policies', [
            'title' => 'Data Retention Policy',
            'summary' => 'Defines institutional retention periods.',
            'content' => 'The policy content.',
            'policy_code' => 'CLIENT-CONTROLLED-CODE',
        ]);

        $createResponse->assertUnprocessable();

        $createResponse = $this->postJson('/api/policies', [
            'title' => 'Data Retention Policy',
            'summary' => 'Defines institutional retention periods.',
            'content' => 'The policy content.',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('status.slug', 'draft');

        $uuid = $createResponse->json('uuid');
        $policyId = $createResponse->json('id');

        $this->assertSame(
            'POL-' . str_pad((string) $policyId, 5, '0', STR_PAD_LEFT),
            $createResponse->json('policy_code')
        );
        $this->assertDatabaseCount('policy_versions', 0);

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $unassignedSponsor->id,
        ])->assertUnprocessable();
        $this->assertDatabaseCount('policy_versions', 0);

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $reviewer->id,
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'sponsor_review');

        $this->assertDatabaseHas('policy_versions', [
            'policy_id' => $policyId,
            'version_number' => 1,
            'sponsor_id' => $reviewer->id,
            'title' => 'Data Retention Policy',
            'content' => 'The policy content.',
        ]);

        Sanctum::actingAs($unassignedSponsor);
        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertForbidden();

        Sanctum::actingAs($reviewer);

        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'Sponsor review complete.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'This role cannot approve the compliance stage.',
        ])->assertForbidden();

        Sanctum::actingAs($assuranceReviewerTwo);

        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'First Assurance approval.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');
        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'A reviewer cannot vote twice.',
        ])->assertUnprocessable();

        Sanctum::actingAs($complianceReviewer);

        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'Second Assurance approval.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($executive);

        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'Management approval complete.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($boardMemberTwo);
        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'Second management approval.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($boardMemberThree);
        $this->postJson("/api/policies/{$uuid}/reject", [
            'comments' => 'First management rejection.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($boardMemberFour);
        $this->postJson("/api/policies/{$uuid}/reject", [
            'comments' => 'Second management rejection.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        Sanctum::actingAs($boardMemberFive);
        $this->postJson("/api/policies/{$uuid}/approve", [
            'comments' => 'The fifth vote breaks the two-to-two split.',
        ])
            ->assertOk()
            ->assertJsonPath('status.slug', 'published');

        $this->assertDatabaseHas('policy_approvals', [
            'stage' => 'sponsor',
            'decision' => 'approved',
        ]);
        $this->assertDatabaseHas('policy_approvals', [
            'stage' => 'assurance_compliance',
            'decision' => 'approved',
        ]);
        $this->assertSame(
            2,
            \App\Models\PolicyApproval::where('stage', 'assurance_compliance')
                ->where('decision', 'approved')
                ->distinct()
                ->count('approver_id')
        );
        $this->assertDatabaseHas('policy_approvals', [
            'stage' => 'management',
            'decision' => 'approved',
            'approver_id' => $executive->id,
        ]);
        $this->assertSame(
            3,
            \App\Models\PolicyApproval::where('stage', 'management')
                ->where('decision', 'approved')
                ->distinct()
                ->count('approver_id')
        );
        $this->assertSame(
            2,
            \App\Models\PolicyApproval::where('stage', 'management')
                ->where('decision', 'rejected')
                ->distinct()
                ->count('approver_id')
        );
        $this->assertDatabaseHas('policy_audit_events', [
            'policy_id' => $policyId,
            'event' => 'approved',
            'actor_id' => $boardMemberFive->id,
            'from_status' => 'management_review',
            'to_status' => 'approved',
        ]);
        $this->assertDatabaseHas('policy_audit_events', [
            'policy_id' => $policyId,
            'event' => 'published',
            'actor_id' => $boardMemberFive->id,
            'from_status' => 'approved',
            'to_status' => 'published',
        ]);
        $this->assertNotNull(
            PolicyVersion::where('policy_id', $policyId)->value('published_at')
        );
        $this->assertDatabaseHas('policies', [
            'id' => $policyId,
            'review_date' => $expectedReviewDate,
        ]);
    }

    public function test_small_assurance_groups_require_two_votes_unless_they_have_one_member(): void
    {
        $ownerRole = UserRole::create(['name' => 'user', 'is_admin' => false]);
        $owner = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $sponsor = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $reviewers = User::factory()->count(2)->create(['user_role_id' => $ownerRole->id]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $sponsorGroup->members()->attach($sponsor);
        $assuranceGroup = PolicyReviewerGroup::create([
            'name' => 'Assurance Reviewers',
            'slug' => 'assurance',
        ]);
        $assuranceGroup->members()->attach($reviewers);
        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);
        $twoMemberPolicy = $this->postJson('/api/policies', [
            'title' => 'Two Member Assurance Quorum Policy',
            'content' => 'Policy content.',
        ])->assertCreated();
        $twoMemberUuid = $twoMemberPolicy->json('uuid');
        $this->postJson("/api/policies/{$twoMemberUuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();
        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$twoMemberUuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        Sanctum::actingAs($reviewers[0]);
        $this->postJson("/api/policies/{$twoMemberUuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');
        Sanctum::actingAs($reviewers[1]);
        $this->postJson("/api/policies/{$twoMemberUuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');

        $assuranceGroup->members()->detach($reviewers[1]->id);
        Sanctum::actingAs($owner);
        $oneMemberPolicy = $this->postJson('/api/policies', [
            'title' => 'One Member Assurance Policy',
            'content' => 'Policy content.',
        ])->assertCreated();
        $oneMemberUuid = $oneMemberPolicy->json('uuid');
        $this->postJson("/api/policies/{$oneMemberUuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();
        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$oneMemberUuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');
        Sanctum::actingAs($reviewers[0]);
        $this->postJson("/api/policies/{$oneMemberUuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'management_review');
    }

    public function test_assurance_rejection_requires_the_group_vote_threshold(): void
    {
        $ownerRole = UserRole::create(['name' => 'user', 'is_admin' => false]);
        $owner = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $sponsor = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $assuranceReviewers = User::factory()->count(3)->create([
            'user_role_id' => $ownerRole->id,
        ]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $sponsorGroup->members()->attach($sponsor);
        $assuranceGroup = PolicyReviewerGroup::create([
            'name' => 'Assurance Reviewers',
            'slug' => 'assurance',
        ]);
        $assuranceGroup->members()->attach($assuranceReviewers);
        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);
        $policy = $this->postJson('/api/policies', [
            'title' => 'Assurance Rejection Threshold Policy',
            'content' => 'Policy content.',
        ])->assertCreated();
        $uuid = $policy->json('uuid');

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/approve")->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        Sanctum::actingAs($assuranceReviewers[0]);
        $this->postJson("/api/policies/{$uuid}/reject", [
            'comments' => 'First Assurance rejection.',
        ])->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        Sanctum::actingAs($assuranceReviewers[1]);
        $this->postJson("/api/policies/{$uuid}/reject", [
            'comments' => 'Second Assurance rejection.',
        ])->assertOk()
            ->assertJsonPath('status.slug', 'rejected');

        $this->assertSame(
            2,
            \App\Models\PolicyApproval::where('stage', 'assurance_compliance')
                ->where('decision', 'rejected')
                ->distinct()
                ->count('approver_id')
        );
    }

    public function test_assurance_revision_request_is_available_again_for_a_resubmitted_version(): void
    {
        $ownerRole = UserRole::create(['name' => 'user', 'is_admin' => false]);
        $owner = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $sponsor = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $assuranceReviewer = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $sponsorGroup->members()->attach($sponsor);
        $assuranceGroup = PolicyReviewerGroup::create([
            'name' => 'Assurance Reviewers',
            'slug' => 'assurance',
        ]);
        $assuranceGroup->members()->attach($assuranceReviewer);
        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);
        $policy = $this->postJson('/api/policies', [
            'title' => 'Assurance Revision Cycle Policy',
            'content' => 'Initial content.',
        ])->assertCreated();
        $uuid = $policy->json('uuid');
        $policyId = $policy->json('id');

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();
        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        Sanctum::actingAs($assuranceReviewer);
        $this->postJson("/api/policies/{$uuid}/request-revision", [
            'comments' => 'Consolidated Assurance changes for version one.',
        ])->assertOk()
            ->assertJsonPath('status.slug', 'revision_requested');

        Sanctum::actingAs($owner);
        $this->putJson("/api/policies/{$uuid}", [
            'content' => 'Revised content.',
        ])->assertOk();
        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertOk()
            ->assertJsonPath('status.slug', 'assurance_compliance_review');

        Sanctum::actingAs($assuranceReviewer);
        $this->postJson("/api/policies/{$uuid}/request-revision", [
            'comments' => 'Consolidated Assurance changes for version two.',
        ])->assertOk()
            ->assertJsonPath('status.slug', 'revision_requested');

        $this->assertSame(
            2,
            \App\Models\PolicyApproval::where('stage', 'assurance_compliance')
                ->where('decision', 'revision_requested')
                ->count()
        );
        $this->assertSame(
            2,
            \App\Models\PolicyApproval::where('stage', 'assurance_compliance')
                ->where('decision', 'revision_requested')
                ->whereIn('policy_version_id', PolicyVersion::where('policy_id', $policyId)->pluck('id'))
                ->distinct()
                ->count('policy_version_id')
        );
    }

    public function test_resubmission_creates_a_new_snapshot_without_changing_the_previous_version(): void
    {
        $ownerRole = UserRole::create(['name' => 'user', 'is_admin' => false]);
        $sponsorRole = UserRole::create(['name' => 'support1', 'is_admin' => false]);
        $owner = User::factory()->create(['user_role_id' => $ownerRole->id]);
        $sponsor = User::factory()->create(['user_role_id' => $sponsorRole->id]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $sponsorGroup->members()->attach($sponsor);
        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);

        $this->getJson('/api/policies/eligible-sponsors')
            ->assertOk()
            ->assertJsonFragment(['id' => $sponsor->id, 'email' => $sponsor->email]);

        $createResponse = $this->postJson('/api/policies', [
            'title' => 'Original policy title',
            'content' => 'Original submitted content.',
        ])->assertCreated();

        $uuid = $createResponse->json('uuid');
        $policyId = $createResponse->json('id');

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();
        $firstVersion = PolicyVersion::where('policy_id', $policyId)
            ->where('version_number', 1)
            ->firstOrFail();

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/request-revision", [
            'comments' => 'Please revise the title and content.',
        ])->assertOk()->assertJsonPath('status.slug', 'revision_requested');

        Sanctum::actingAs($owner);
        $this->putJson("/api/policies/{$uuid}", [
            'title' => 'Revised policy title',
            'content' => 'Revised submitted content.',
        ])->assertOk();

        $this->assertDatabaseHas('policy_versions', [
            'id' => $firstVersion->id,
            'title' => 'Original policy title',
            'content' => 'Original submitted content.',
        ]);

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $sponsor->id,
        ])->assertOk();

        $this->assertDatabaseHas('policy_versions', [
            'policy_id' => $policyId,
            'version_number' => 2,
            'title' => 'Revised policy title',
            'content' => 'Revised submitted content.',
        ]);
        $this->assertDatabaseCount('policy_versions', 2);

        Sanctum::actingAs($sponsor);
        $this->postJson("/api/policies/{$uuid}/request-revision", [
            'comments' => 'Return for a final draft change.',
        ])->assertOk();

        Sanctum::actingAs($owner);
        $this->putJson("/api/policies/{$uuid}", [
            'policy_code' => 'OWNER-CHANGED-CODE',
        ])->assertUnprocessable();
    }

    public function test_policy_owner_cannot_make_review_decisions_even_with_an_approver_role(): void
    {
        $reviewerRole = UserRole::create(['name' => 'support1', 'is_admin' => false]);
        $owner = User::factory()->create(['user_role_id' => $reviewerRole->id]);
        $eligibleSponsor = User::factory()->create(['user_role_id' => $reviewerRole->id]);
        $sponsorGroup = PolicyReviewerGroup::create([
            'name' => 'Eligible Sponsors',
            'slug' => 'eligible-sponsors',
        ]);
        $sponsorGroup->members()->attach($eligibleSponsor);
        $this->seedPolicyStatuses();

        Sanctum::actingAs($owner);

        $createResponse = $this->postJson('/api/policies', [
            'title' => 'Owner Review Separation Policy',
            'content' => 'Policy content.',
        ])->assertCreated();

        $uuid = $createResponse->json('uuid');

        $this->postJson("/api/policies/{$uuid}/submit", [
            'sponsor_id' => $eligibleSponsor->id,
        ])->assertOk();

        $this->postJson("/api/policies/{$uuid}/approve")
            ->assertForbidden();

        $this->postJson("/api/policies/{$uuid}/request-revision", [
            'comments' => 'Owner cannot review this policy.',
        ])->assertForbidden();

        $this->postJson("/api/policies/{$uuid}/reject", [
            'comments' => 'Owner cannot review this policy.',
        ])->assertForbidden();

        $this->assertDatabaseCount('policy_approvals', 0);
        $this->assertDatabaseHas('policies', [
            'uuid' => $uuid,
            'status_id' => \App\Models\PolicyStatus::where('slug', 'sponsor_review')->value('id'),
        ]);
    }

    private function seedPolicyStatuses(): void
    {
        $statuses = [
            'draft',
            'submitted',
            'sponsor_review',
            'assurance_compliance_review',
            'management_review',
            'revision_requested',
            'approved',
            'rejected',
            'published',
            'review_due',
            'archived',
        ];

        foreach ($statuses as $slug) {
            PolicyStatus::create([
                'name' => str($slug)->headline()->toString(),
                'slug' => $slug,
            ]);
        }
    }
}
