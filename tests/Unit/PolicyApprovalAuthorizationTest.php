<?php

namespace Tests\Unit;

use App\Models\Policy;
use App\Models\PolicyReviewerGroup;
use App\Models\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Models\UserRole;
use App\Policies\PolicyPolicy;
use App\Services\PolicyWorkflow;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PolicyApprovalAuthorizationTest extends TestCase
{
    public function test_owner_with_an_approver_role_cannot_approve_their_own_policy(): void
    {
        [$owner, $policy] = $this->makeOwnerAndPolicy();

        $this->assertFalse((new PolicyPolicy())->approve($owner, $policy));
    }

    public function test_another_eligible_reviewer_can_approve_the_policy(): void
    {
        [$owner, $policy] = $this->makeOwnerAndPolicy();
        $reviewer = new User();
        $reviewer->id = 2;
        $reviewer->setRelation('userRole', new UserRole(['name' => 'support1']));
        $policy->setRelation('currentVersion', new PolicyVersion(['sponsor_id' => $reviewer->id]));

        $this->assertFalse((new PolicyPolicy())->approve($owner, $policy));
        $this->assertTrue((new PolicyPolicy())->approve($reviewer, $policy));
    }

    public function test_only_the_assigned_sponsor_can_approve_the_sponsor_stage(): void
    {
        [, $policy] = $this->makeOwnerAndPolicy();
        $assignedSponsor = new User();
        $assignedSponsor->id = 2;
        $assignedSponsor->setRelation('userRole', new UserRole(['name' => 'user']));
        $unassignedSponsor = new User();
        $unassignedSponsor->id = 3;
        $unassignedSponsor->setRelation('userRole', new UserRole(['name' => 'support1']));
        $policy->setRelation('currentVersion', new PolicyVersion(['sponsor_id' => $assignedSponsor->id]));

        $policyPolicy = new PolicyPolicy();
        $this->assertTrue($policyPolicy->approve($assignedSponsor, $policy));
        $this->assertFalse($policyPolicy->approve($unassignedSponsor, $policy));
    }

    public function test_assurance_and_management_approval_require_policy_group_membership(): void
    {
        [$owner, $policy] = $this->makeOwnerAndPolicy();
        $reviewer = new User();
        $reviewer->id = 2;
        $reviewer->setRelation('userRole', new UserRole(['name' => 'user']));
        $reviewer->setRelation('policyReviewerGroups', collect([
            new PolicyReviewerGroup(['slug' => 'assurance']),
        ]));
        $policy->setRelation('status', new PolicyStatus(['slug' => 'assurance_compliance_review']));

        $policyPolicy = new PolicyPolicy();
        $this->assertTrue($policyPolicy->approve($reviewer, $policy));

        $reviewer->setRelation('policyReviewerGroups', collect([
            new PolicyReviewerGroup(['slug' => 'management']),
        ]));
        $policy->setRelation('status', new PolicyStatus(['slug' => 'management_review']));
        $this->assertTrue($policyPolicy->approve($reviewer, $policy));

        $reviewer->setRelation('policyReviewerGroups', collect());
        $this->assertFalse($policyPolicy->approve($reviewer, $policy));
    }

    public function test_workflow_rejects_owner_review_decisions_directly(): void
    {
        [$owner, $policy] = $this->makeOwnerAndPolicy();
        $workflow = new PolicyWorkflow();

        foreach ([
            fn () => $workflow->approve($policy, $owner),
            fn () => $workflow->requestRevision($policy, $owner, 'Owner cannot review this policy.'),
            fn () => $workflow->reject($policy, $owner, 'Owner cannot review this policy.'),
        ] as $decision) {
            try {
                $decision();
                $this->fail('Expected the policy owner review decision to be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('approver_id', $exception->errors());
            }
        }
    }

    private function makeOwnerAndPolicy(): array
    {
        $owner = new User();
        $owner->id = 1;
        $owner->setRelation('userRole', new UserRole(['name' => 'support1']));

        $status = new PolicyStatus(['slug' => 'sponsor_review']);
        $policy = new Policy(['owner_id' => 1]);
        $policy->setRelation('status', $status);

        return [$owner, $policy];
    }
}
