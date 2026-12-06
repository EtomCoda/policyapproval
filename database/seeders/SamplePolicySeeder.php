<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyCategory;
use App\Models\PolicyStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class SamplePolicySeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'etomdanielex@gmail.com')->firstOrFail();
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
                'effective_date' => now()->subMonths(2)->toDateString(),
                'review_date' => now()->addMonths(10)->toDateString(),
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

            $isSubmitted = in_array($sample['status_slug'], [
                'sponsor_review',
                'assurance_compliance_review',
                'published',
            ], true);
            $version = $isSubmitted
                ? $policy->versions()->updateOrCreate(
                    ['version_number' => 1],
                    [
                        'title' => $sample['title'],
                        'content' => $sample['content'],
                        'change_summary' => 'Sample seed policy',
                        'submitted_by' => $owner->id,
                        'submitted_at' => now()->subDays(7),
                        'published_at' => $sample['status_slug'] === 'published'
                            ? now()->subMonths(2)
                            : null,
                    ]
                )
                : null;

            if ($sample['status_slug'] === 'published') {
                foreach (['sponsor', 'assurance_compliance', 'management'] as $stage) {
                    PolicyApproval::updateOrCreate(
                        ['policy_version_id' => $version->id, 'stage' => $stage],
                        [
                            'approver_id' => $owner->id,
                            'decision' => 'approved',
                            'comments' => 'Sample approval for development.',
                            'decided_at' => now()->subMonths(2),
                        ]
                    );
                }
            }

            if ($sample['status_slug'] === 'assurance_compliance_review') {
                PolicyApproval::updateOrCreate(
                    ['policy_version_id' => $version->id, 'stage' => 'sponsor'],
                    [
                        'approver_id' => $owner->id,
                        'decision' => 'approved',
                        'comments' => 'Sample sponsor approval for development.',
                        'decided_at' => now()->subDays(3),
                    ]
                );
            }

            $this->recordEvent($policy, $owner->id, 'created', null, 'draft');

            if ($isSubmitted) {
                $this->recordEvent($policy, $owner->id, 'submitted', 'draft', 'sponsor_review');
            }

            if (in_array($sample['status_slug'], ['assurance_compliance_review', 'published'], true)) {
                $this->recordEvent(
                    $policy,
                    $owner->id,
                    'approved',
                    'sponsor_review',
                    'assurance_compliance_review'
                );
            }

            if ($sample['status_slug'] === 'published') {
                $this->recordEvent(
                    $policy,
                    $owner->id,
                    'approved',
                    'assurance_compliance_review',
                    'management_review'
                );
                $this->recordEvent($policy, $owner->id, 'approved', 'management_review', 'approved');
                $this->recordEvent($policy, $owner->id, 'published', 'approved', 'published');
            }
        }
    }

    private function recordEvent(
        Policy $policy,
        int $actorId,
        string $event,
        ?string $fromStatus,
        string $toStatus
    ): void {
        PolicyAuditEvent::firstOrCreate(
            [
                'policy_id' => $policy->id,
                'event' => $event,
                'to_status' => $toStatus,
            ],
            [
                'actor_id' => $actorId,
                'from_status' => $fromStatus,
                'metadata' => ['seeded' => true],
            ]
        );
    }
}
