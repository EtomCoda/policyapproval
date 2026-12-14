<?php

namespace Tests\Unit;

use App\Models\Policy;
use App\Notifications\PolicyWorkflowNotification;
use Tests\TestCase;

class PolicyWorkflowNotificationTest extends TestCase
{
    public function test_review_notification_includes_policy_details_and_frontend_url(): void
    {
        config(['app.frontend_url' => 'https://frontend.example.test/']);

        $policy = new Policy([
            'uuid' => 'policy-uuid',
            'policy_code' => 'POL-00001',
            'title' => 'Data Retention Policy',
        ]);
        $policy->setRelation('department', null);
        $policy->setRelation('owner', null);
        $policy->setRelation('status', null);

        $notification = new PolicyWorkflowNotification(
            $policy,
            PolicyWorkflowNotification::REVIEW_REQUESTED,
            ['stage' => 'sponsor_review']
        );
        $payload = $notification->toDatabase(new \stdClass);

        $this->assertSame('review_requested', $payload['type']);
        $this->assertSame('Policy Pending Your Review', $payload['title']);
        $this->assertSame(
            'The policy "Data Retention Policy" has been sent for your review and approval.',
            $payload['message']
        );
        $this->assertSame('https://frontend.example.test/policies/policy-uuid', $payload['url']);

        $email = $notification->toMail((object) [
            'name' => 'Policy Reviewer',
            'email' => 'reviewer@example.test',
        ])->render();

        $this->assertStringContainsString('Dear Policy Reviewer', $email);
        $this->assertStringContainsString('POL-00001', $email);
    }

    public function test_revision_notification_retains_reviewer_comment(): void
    {
        $policy = new Policy([
            'uuid' => 'policy-uuid',
            'title' => 'Data Retention Policy',
        ]);

        $payload = (new PolicyWorkflowNotification(
            $policy,
            PolicyWorkflowNotification::REVISION_REQUESTED,
            ['comment' => 'Please clarify the retention period.']
        ))->toDatabase(new \stdClass);

        $this->assertSame('Please clarify the retention period.', $payload['comment']);
    }
}
