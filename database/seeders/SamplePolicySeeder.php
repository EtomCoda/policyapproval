<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyCategory;
use App\Models\PolicyReviewerGroup;
use App\Models\PolicyStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class SamplePolicySeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'etomdanielex@gmail.com')->first();
        if (!$owner) {
            $existingOwnerId = Policy::withTrashed()
                ->where('policy_code', 'DEMO-POL-001')
                ->value('owner_id');
            $owner = $existingOwnerId ? User::find($existingOwnerId) : null;
        }
        if (!$owner) {
            throw new \RuntimeException('Seed the policy demo owner or an existing demo policy before sample policies.');
        }

        $sponsor = PolicyReviewerGroup::where('slug', 'eligible-sponsors')
            ->firstOrFail()
            ->members()
            ->orderBy('users.id')
            ->firstOrFail();
        $assuranceReviewers = PolicyReviewerGroup::where('slug', 'assurance')
            ->firstOrFail()
            ->members()
            ->orderBy('users.id')
            ->get();
        $managementMembers = PolicyReviewerGroup::where('slug', 'management')
            ->firstOrFail()
            ->members()
            ->orderBy('users.id')
            ->get();
        if ($assuranceReviewers->count() < 2 || $managementMembers->count() < 3) {
            throw new \RuntimeException('Seed at least two assurance and three management reviewers before sample policies.');
        }
        $assuranceQuorum = $assuranceReviewers->take(2);
        $departmentId = Department::query()->value('id');

        if (!$departmentId) {
            throw new \RuntimeException('Seed departments before sample policies.');
        }

        $samples = [
            [
                'policy_code' => 'DEMO-POL-001',
                'title' => 'Data Protection and Privacy Policy',
                'summary' => 'Guidance for handling institutional and personal information.',
                'content' => 'Sample policy text for data protection and privacy.',
                'category_slug' => 'data-protection-privacy',
                'status_slug' => 'published',
                'effective_date' => now()->toDateString(),
                'review_date' => now()->addDays(config('app.policy_review_interval_days'))->toDateString(),
            ],
            [
                'policy_code' => 'DEMO-POL-002',
                'title' => 'Staff Code of Conduct',
                'summary' => 'Expected standards of professional conduct for staff.',
                'content' => 'Sample policy text for staff conduct.',
                'category_slug' => 'code-of-conduct',
                'status_slug' => 'assurance_compliance_review',
                'effective_date' => null,
                'review_date' => null,
            ],
            [
                'policy_code' => 'DEMO-POL-003',
                'title' => 'Procurement and Purchasing Policy',
                'summary' => 'Controls and approval requirements for institutional purchasing.',
                'content' => 'Sample policy text for procurement and purchasing.',
                'category_slug' => 'procurement',
                'status_slug' => 'draft',
                'effective_date' => null,
                'review_date' => null,
            ],
        ];

        foreach ($samples as $sample) {
            $categoryId = PolicyCategory::where('slug', $sample['category_slug'])->value('id');
            $statusId = PolicyStatus::where('slug', $sample['status_slug'])->value('id');

            if (!$categoryId || !$statusId) {
                throw new \RuntimeException('Seed policy categories and policy statuses before sample policies.');
            }

            $policy = Policy::withTrashed()->updateOrCreate(
                ['policy_code' => $sample['policy_code']],
                [
                    'title' => $sample['title'],
                    'summary' => $sample['summary'],
                    'content' => $sample['content'],
                    'owner_id' => $owner->id,
                    'department_id' => $departmentId,
                    'category_id' => $categoryId,
                    'status_id' => $statusId,
                    'effective_date' => $sample['effective_date'],
                    'review_date' => $sample['review_date'],
                    'archived_at' => null,
                ]
            );

            if ($policy->trashed()) {
                $policy->restore();
            }

            PolicyAuditEvent::where('policy_id', $policy->id)
                ->whereJsonContains('metadata->seeded', true)
                ->delete();

            $isSubmitted = in_array($sample['status_slug'], [
                'sponsor_review',
                'assurance_compliance_review',
                'published',
            ], true);
            $publishedAt = $sample['status_slug'] === 'published'
                ? now()->subMonths(2)
                : null;
            $submittedAt = $publishedAt
                ? $publishedAt->copy()->subDays(5)
                : now()->subDays(7);
            $version = $isSubmitted
                ? $policy->versions()->updateOrCreate(
                    ['version_number' => 1],
                    [
                        'title' => $sample['title'],
                        'summary' => $sample['summary'],
                        'content' => $sample['content'],
                        'change_summary' => 'Sample seed policy',
                        'submitted_by' => $owner->id,
                        'sponsor_id' => $sponsor->id,
                        'submitted_at' => $submittedAt,
                        'published_at' => $publishedAt,
                    ]
                )
                : null;

            if ($sample['status_slug'] === 'published') {
                foreach ([
                    'sponsor' => [$sponsor, $submittedAt->copy()->addDay()],
                ] as $stage => [$approver, $decidedAt]) {
                    PolicyApproval::updateOrCreate(
                        ['policy_version_id' => $version->id, 'stage' => $stage],
                        [
                            'approver_id' => $approver->id,
                            'decision' => 'approved',
                            'comments' => 'Sample approval for development.',
                            'decided_at' => $decidedAt,
                        ]
                    );
                }

                foreach ($assuranceQuorum as $index => $reviewer) {
                    PolicyApproval::updateOrCreate(
                        [
                            'policy_version_id' => $version->id,
                            'stage' => 'assurance_compliance',
                            'approver_id' => $reviewer->id,
                        ],
                        [
                            'decision' => 'approved',
                            'comments' => 'Sample Assurance approval for development.',
                            'decided_at' => $submittedAt->copy()->addDays($index + 2),
                        ]
                    );
                }
                PolicyApproval::where('policy_version_id', $version->id)
                    ->where('stage', 'assurance_compliance')
                    ->whereNotIn('approver_id', $assuranceQuorum->pluck('id'))
                    ->delete();

                foreach ($managementMembers->take(3)->values() as $index => $member) {
                    PolicyApproval::updateOrCreate(
                        ['policy_version_id' => $version->id, 'stage' => 'management', 'approver_id' => $member->id],
                        [
                            'decision' => 'approved',
                            'comments' => 'Sample management approval for development.',
                            'decided_at' => $submittedAt->copy()->addDays($index + 3),
                        ]
                    );
                }
                PolicyApproval::where('policy_version_id', $version->id)
                    ->where('stage', 'management')
                    ->whereNotIn('approver_id', $managementMembers->take(3)->pluck('id'))
                    ->delete();
            }

            if ($sample['status_slug'] === 'assurance_compliance_review') {
                PolicyApproval::updateOrCreate(
                    ['policy_version_id' => $version->id, 'stage' => 'sponsor'],
                    [
                        'approver_id' => $sponsor->id,
                        'decision' => 'approved',
                        'comments' => 'Sample sponsor approval for development.',
                        'decided_at' => now()->subDays(3),
                    ]
                );
            }

            $createdAt = $submittedAt->copy()->subDay();
            $this->recordEvent($policy, $owner->id, 'created', null, 'draft', $createdAt);

            if ($isSubmitted) {
                $this->recordEvent(
                    $policy,
                    $owner->id,
                    'submitted',
                    'draft',
                    'sponsor_review',
                    $submittedAt
                );
            }

            if (in_array($sample['status_slug'], ['assurance_compliance_review', 'published'], true)) {
                $this->recordEvent(
                    $policy,
                    $sponsor->id,
                    'approved',
                    'sponsor_review',
                    'assurance_compliance_review',
                    $sample['status_slug'] === 'published'
                        ? $submittedAt->copy()->addDay()
                        : now()->subDays(3)
                );
            }

            if ($sample['status_slug'] === 'published') {
                $firstAssuranceReviewer = $assuranceQuorum->first();
                $secondAssuranceReviewer = $assuranceQuorum->last();
                $this->recordEvent(
                    $policy,
                    $firstAssuranceReviewer->id,
                    'policy_vote_recorded',
                    'assurance_compliance_review',
                    'assurance_compliance_review',
                    $submittedAt->copy()->addDays(2)
                );
                $this->recordEvent(
                    $policy,
                    $secondAssuranceReviewer->id,
                    'approved',
                    'assurance_compliance_review',
                    'management_review',
                    $submittedAt->copy()->addDays(3)
                );
                foreach ($managementMembers->take(2)->values() as $index => $member) {
                    $this->recordEvent(
                        $policy,
                        $member->id,
                        'policy_vote_recorded',
                        'management_review',
                        'management_review',
                        $submittedAt->copy()->addDays($index + 3)
                    );
                }
                $finalManagementMember = $managementMembers->get(2);
                $this->recordEvent(
                    $policy,
                    $finalManagementMember->id,
                    'approved',
                    'management_review',
                    'approved',
                    $submittedAt->copy()->addDays(5)
                );
                $this->recordEvent(
                    $policy,
                    $finalManagementMember->id,
                    'published',
                    'approved',
                    'published',
                    $publishedAt
                );
            }
        }
    }

    private function recordEvent(
        Policy $policy,
        int $actorId,
        string $event,
        ?string $fromStatus,
        string $toStatus,
        \Illuminate\Support\Carbon $occurredAt
    ): void {
        $identity = [
            'policy_id' => $policy->id,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
        ];
        if ($event === 'management_approval_recorded' || $event === 'policy_vote_recorded') {
            $identity['actor_id'] = $actorId;
        }

        $auditEvent = PolicyAuditEvent::firstOrNew($identity);
        $auditEvent->fill([
            'actor_id' => $actorId,
            'from_status' => $fromStatus,
            'metadata' => ['seeded' => true],
        ]);
        $auditEvent->created_at = $occurredAt;
        $auditEvent->save();
    }
}
