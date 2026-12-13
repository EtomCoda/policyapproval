<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Services\PolicyNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PolicyWorkflow
{
    public function submit(Policy $policy, User $actor, User $sponsor): Policy
    {
        $this->ensureActorIsNotOwner($policy, $sponsor);
        $this->ensureActorIsPolicyReviewer($sponsor, 'eligible-sponsors');

        return DB::transaction(function () use ($policy, $actor, $sponsor) {
            $policy = Policy::query()
                ->lockForUpdate()
                ->findOrFail($policy->id);
            $policy->load('status');

            if (!in_array($policy->status?->slug, ['draft', 'revision_requested'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or revision-requested policies can be submitted.',
                ]);
            }

            $versionNumber = ((int) $policy->versions()->max('version_number')) + 1;

            $policy->versions()->create([
                'version_number' => $versionNumber,
                'title' => $policy->title,
                'content' => $policy->content,
                'submitted_by' => $actor->id,
                'sponsor_id' => $sponsor->id,
                'submitted_at' => now(),
                'change_summary' => $versionNumber === 1
                    ? 'Initial submission'
                    : 'Resubmission after review',
            ]);

            $this->transition(
                $policy,
                'sponsor_review',
                $actor,
                'submitted',
                ['version_number' => $versionNumber]
            );

            return $policy->fresh(['status', 'versions.sponsor', 'owner', 'department', 'category']);
        });
    }

    public function approve(Policy $policy, User $actor, ?string $comments = null): Policy
    {
        $this->ensureActorIsNotOwner($policy, $actor);

        return DB::transaction(function () use ($policy, $actor, $comments) {
            $policy = Policy::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($policy->id);
            $currentSlug = $policy->status?->slug;

            if ($currentSlug === 'sponsor_review') {
                $stage = 'sponsor';
                $nextStatus = 'assurance_compliance_review';
            } elseif ($currentSlug === 'assurance_compliance_review') {
                $stage = 'assurance_compliance';
                $nextStatus = 'management_review';
            } elseif ($currentSlug === 'management_review') {
                $stage = 'management';
                $nextStatus = 'approved';
            } else {
                throw ValidationException::withMessages([
                    'status' => 'This policy is not awaiting approval.',
                ]);
            }

            if ($stage === 'sponsor') {
                $this->ensureActorCanReviewCurrentStage($policy, $actor);
            } elseif ($stage === 'assurance_compliance') {
                $this->ensureActorIsPolicyReviewer($actor, 'assurance');
            } elseif ($stage === 'management') {
                $this->ensureActorIsPolicyReviewer($actor, 'management');
            }

            $this->recordDecision($policy, $stage, 'approved', $actor, $comments);

            // 75% of eligible approvers (same people who get the notification) must approve to move on.
            $versionId = $policy->versions()->latest('version_number')->value('id');
            $approvals = PolicyApproval::query()
                ->where('policy_version_id', $versionId)
                ->where('stage', $stage)
                ->where('decision', 'approved')
                ->distinct()
                ->count('approver_id');
            $required = app(PolicyNotificationService::class)->requiredApprovals($policy, $currentSlug);

            if ($approvals < $required) {
                $this->recordPendingApproval($policy, $actor, $stage, $approvals, $required);

                return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
            }

            $this->transition(
                $policy,
                $nextStatus,
                $actor,
                'approved',
                ['stage' => $stage]
            );

            if ($stage === 'management') {
                return $this->publishApprovedPolicy($policy, $actor, null, null);
            }

            return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
        });
    }

    public function requestRevision(Policy $policy, User $actor, string $comments): Policy
    {
        $this->ensureActorIsNotOwner($policy, $actor);

        if (!in_array($policy->status?->slug, [
            'sponsor_review',
            'assurance_compliance_review',
            'management_review',
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only policies under review can be returned for revision.',
            ]);
        }
        $this->ensureActorCanReviewCurrentStage($policy, $actor);

        return DB::transaction(function () use ($policy, $actor, $comments) {
            $stage = match ($policy->status->slug) {
                'sponsor_review' => 'sponsor',
                'assurance_compliance_review' => 'assurance_compliance',
                default => 'management',
            };
            $this->recordDecision($policy, $stage, 'revision_requested', $actor, $comments);
            $this->transition($policy, 'revision_requested', $actor, 'revision_requested', ['stage' => $stage], $comments);

            return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
        });
    }

    public function reject(Policy $policy, User $actor, string $comments): Policy
    {
        $this->ensureActorIsNotOwner($policy, $actor);

        if (!in_array($policy->status?->slug, [
            'sponsor_review',
            'assurance_compliance_review',
            'management_review',
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only policies under review can be rejected.',
            ]);
        }
        $this->ensureActorCanReviewCurrentStage($policy, $actor);

        return DB::transaction(function () use ($policy, $actor, $comments) {
            $stage = match ($policy->status->slug) {
                'sponsor_review' => 'sponsor',
                'assurance_compliance_review' => 'assurance_compliance',
                default => 'management',
            };
            $this->recordDecision($policy, $stage, 'rejected', $actor, $comments);
            $this->transition($policy, 'rejected', $actor, 'rejected', ['stage' => $stage], $comments);

            return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
        });
    }

    public function publish(Policy $policy, User $actor, ?string $effectiveDate = null, ?string $reviewDate = null): Policy
    {
        $this->ensureActorIsPolicyReviewer($actor, 'management');

        if ($policy->status?->slug !== 'approved') {
            throw ValidationException::withMessages([
                'status' => 'Only approved policies can be published.',
            ]);
        }

        return DB::transaction(function () use ($policy, $actor, $effectiveDate, $reviewDate) {
            return $this->publishApprovedPolicy($policy, $actor, $effectiveDate, $reviewDate);
        });
    }

    private function publishApprovedPolicy(
        Policy $policy,
        User $actor,
        ?string $effectiveDate,
        ?string $reviewDate
    ): Policy {
        $effective = $effectiveDate ? Carbon::parse($effectiveDate) : now();
        $review = $reviewDate ? Carbon::parse($reviewDate) : $effective->copy()->addYear();

        $policy->update([
            'effective_date' => $effective->toDateString(),
            'review_date' => $review->toDateString(),
        ]);

        $currentVersion = $policy->versions()->latest('version_number')->first();
        if (!$currentVersion) {
            throw ValidationException::withMessages([
                'version' => 'The policy has no submitted version to publish.',
            ]);
        }

        $publishedAt = now();
        $currentVersion->update(['published_at' => $publishedAt]);

        $this->transition($policy, 'published', $actor, 'published', [
            'effective_date' => $effective->toDateString(),
            'review_date' => $review->toDateString(),
            'version_number' => $currentVersion->version_number,
        ]);

        return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
    }

    public function archive(Policy $policy, User $actor): Policy
    {
        if (!in_array($policy->status?->slug, ['published', 'approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'This policy cannot be archived from its current status.',
            ]);
        }

        return DB::transaction(function () use ($policy, $actor) {
            $policy->update(['archived_at' => now()->toDateString()]);
            $this->transition($policy, 'archived', $actor, 'archived');

            return $policy->fresh(['status', 'versions', 'owner', 'department', 'category']);
        });
    }

    private function recordDecision(
        Policy $policy,
        string $stage,
        string $decision,
        User $actor,
        ?string $comments
    ): void {
        $version = $policy->versions()->latest('version_number')->first();

        if (!$version) {
            throw ValidationException::withMessages([
                'version' => 'The policy has no submitted version.',
            ]);
        }

        if ($decision === 'approved' && PolicyApproval::query()
            ->where('policy_version_id', $version->id)
            ->where('stage', $stage)
            ->where('approver_id', $actor->id)
            ->where('decision', 'approved')
            ->exists()) {
            throw ValidationException::withMessages([
                'approver_id' => 'You have already approved this policy stage.',
            ]);
        }

        PolicyApproval::create([
            'policy_version_id' => $version->id,
            'stage' => $stage,
            'approver_id' => $actor->id,
            'decision' => $decision,
            'comments' => $comments,
            'decided_at' => now(),
        ]);
    }

    private function ensureActorIsNotOwner(Policy $policy, User $actor): void
    {
        if ((int) $policy->owner_id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'approver_id' => 'Policy owners cannot make review decisions on their own policies.',
            ]);
        }
    }

    private function ensureActorCanReviewCurrentStage(Policy $policy, User $actor): void
    {
        if ($policy->status?->slug === 'sponsor_review') {
            $eligible = app(PolicyNotificationService::class)->recipientsForStage($policy, 'sponsor_review');
            if (! $eligible->contains('id', $actor->id)) {
                throw ValidationException::withMessages([
                    'approver_id' => 'Only a sponsor in this policy\'s department may review it.',
                ]);
            }
        } elseif ($policy->status?->slug === 'assurance_compliance_review') {
            $this->ensureActorIsPolicyReviewer($actor, 'assurance');
        } elseif ($policy->status?->slug === 'management_review') {
            $this->ensureActorIsPolicyReviewer($actor, 'management');
        }
    }

    private function ensureActorIsPolicyReviewer(User $actor, string $groupSlug): void
    {
        $isReviewer = $actor->relationLoaded('policyReviewerGroups')
            ? $actor->policyReviewerGroups->contains('slug', $groupSlug)
            : $actor->policyReviewerGroups()->where('slug', $groupSlug)->exists();

        if (!$isReviewer) {
            throw ValidationException::withMessages([
                'approver_id' => 'You are not a member of the assigned policy reviewer group.',
            ]);
        }
    }

    private function recordPendingApproval(Policy $policy, User $actor, string $stage, int $approvals, int $required): void
    {
        PolicyAuditEvent::create([
            'policy_id' => $policy->id,
            'actor_id' => $actor->id,
            'event' => "{$stage}_approval_recorded",
            'from_status' => $policy->status?->slug,
            'to_status' => $policy->status?->slug,
            'metadata' => [
                'stage' => $stage,
                'approvals' => $approvals,
                'required_approvals' => $required,
            ],
        ]);
    }

    private function transition(
        Policy $policy,
        string $statusSlug,
        User $actor,
        string $event,
        array $metadata = [],
        ?string $comments = null
    ): void {
        $status = PolicyStatus::where('slug', $statusSlug)->firstOrFail();
        $fromStatus = $policy->status?->slug;

        $policy->update(['status_id' => $status->id]);

        PolicyAuditEvent::create([
            'policy_id' => $policy->id,
            'actor_id' => $actor->id,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $statusSlug,
            'metadata' => $metadata,
        ]);

        $policy->setRelation('status', $status);

        // Notifications + emails + reminder tracking for every status change
        app(PolicyNotificationService::class)->handleTransition($policy, $statusSlug, $actor, $comments);
    }
}