<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyReviewerGroup;
use App\Models\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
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

            [$stage, $groupSlug, $nextStatus] = $this->reviewStage($currentSlug);
            $this->ensureActorCanReviewStage($policy, $actor, $groupSlug);

            $this->recordDecision($policy, $stage, 'approved', $actor, $comments);

            $voteCounts = null;
            if ($groupSlug !== null) {
                $voteCounts = $this->groupVoteCounts($policy, $stage, $groupSlug);
                if ($voteCounts['approvals'] < $voteCounts['required_votes']) {
                    $this->recordPendingGroupVote($policy, $actor, $stage, 'approved', $voteCounts);

                    return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
                }
            }

            $this->transition(
                $policy,
                $nextStatus,
                $actor,
                'approved',
                array_merge(['stage' => $stage], $voteCounts ?? [])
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

        return DB::transaction(function () use ($policy, $actor, $comments) {
            $policy = Policy::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($policy->id);
            [$stage, $groupSlug] = $this->reviewStage($policy->status?->slug);
            $this->ensureActorCanReviewStage($policy, $actor, $groupSlug);
            $versionId = $policy->versions()->latest('version_number')->value('id');

            if (PolicyApproval::query()
                ->where('policy_version_id', $versionId)
                ->where('stage', $stage)
                ->where('decision', 'revision_requested')
                ->exists()) {
                throw ValidationException::withMessages([
                    'stage' => 'A revision request has already been submitted for this stage and policy version.',
                ]);
            }

            $this->recordDecision($policy, $stage, 'revision_requested', $actor, $comments);
            $this->transition($policy, 'revision_requested', $actor, 'revision_requested', ['stage' => $stage]);

            return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
        });
    }

    public function reject(Policy $policy, User $actor, string $comments): Policy
    {
        $this->ensureActorIsNotOwner($policy, $actor);

        return DB::transaction(function () use ($policy, $actor, $comments) {
            $policy = Policy::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($policy->id);
            [$stage, $groupSlug] = $this->reviewStage($policy->status?->slug);
            $this->ensureActorCanReviewStage($policy, $actor, $groupSlug);
            $this->recordDecision($policy, $stage, 'rejected', $actor, $comments);

            if ($groupSlug !== null) {
                $voteCounts = $this->groupVoteCounts($policy, $stage, $groupSlug);
                if ($voteCounts['rejections'] < $voteCounts['required_votes']) {
                    $this->recordPendingGroupVote($policy, $actor, $stage, 'rejected', $voteCounts);

                    return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
                }
            }

            $this->transition(
                $policy,
                'rejected',
                $actor,
                'rejected',
                array_merge(['stage' => $stage], $voteCounts ?? [])
            );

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
        $review = $reviewDate
            ? Carbon::parse($reviewDate)
            : $effective->copy()->addDays(config('app.policy_review_interval_days'));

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

        if (in_array($decision, ['approved', 'rejected'], true) && PolicyApproval::query()
            ->where('policy_version_id', $version->id)
            ->where('stage', $stage)
            ->where('approver_id', $actor->id)
            ->whereIn('decision', ['approved', 'rejected'])
            ->exists()) {
            throw ValidationException::withMessages([
                'approver_id' => 'You have already voted on this policy stage and version.',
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
            $version = $policy->versions()->latest('version_number')->first();
            if (!$version || (int) $version->sponsor_id !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'approver_id' => 'Only the sponsor assigned to this policy version may review it.',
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

    private function reviewStage(?string $status): array
    {
        return match ($status) {
            'sponsor_review' => ['sponsor', null, 'assurance_compliance_review'],
            'assurance_compliance_review' => ['assurance_compliance', 'assurance', 'management_review'],
            'management_review' => ['management', 'management', 'approved'],
            default => throw ValidationException::withMessages([
                'status' => 'This policy is not awaiting review.',
            ]),
        };
    }

    private function ensureActorCanReviewStage(
        Policy $policy,
        User $actor,
        ?string $groupSlug
    ): void {
        if ($groupSlug === null) {
            $this->ensureActorCanReviewCurrentStage($policy, $actor);

            return;
        }

        $this->ensureActorIsPolicyReviewer($actor, $groupSlug);
    }

    private function groupVoteCounts(Policy $policy, string $stage, string $groupSlug): array
    {
        $versionId = $policy->versions()->latest('version_number')->value('id');
        $groupSize = PolicyReviewerGroup::query()
            ->where('slug', $groupSlug)
            ->firstOrFail()
            ->members()
            ->count();
        $requiredVotes = $groupSize <= 1
            ? 1
            : max(2, (int) floor($groupSize * 0.75));
        $approvals = PolicyApproval::query()
            ->where('policy_version_id', $versionId)
            ->where('stage', $stage)
            ->where('decision', 'approved')
            ->distinct()
            ->count('approver_id');
        $rejections = PolicyApproval::query()
            ->where('policy_version_id', $versionId)
            ->where('stage', $stage)
            ->where('decision', 'rejected')
            ->distinct()
            ->count('approver_id');

        return [
            'group_size' => $groupSize,
            'required_votes' => $requiredVotes,
            'approvals' => $approvals,
            'rejections' => $rejections,
        ];
    }

    private function recordPendingGroupVote(
        Policy $policy,
        User $actor,
        string $stage,
        string $decision,
        array $voteCounts
    ): void {
        $status = $policy->status?->slug;
        PolicyAuditEvent::create([
            'policy_id' => $policy->id,
            'actor_id' => $actor->id,
            'event' => 'policy_vote_recorded',
            'from_status' => $status,
            'to_status' => $status,
            'metadata' => array_merge([
                'decision' => $decision,
            ], $voteCounts, ['stage' => $stage]),
        ]);
    }

    private function transition(
        Policy $policy,
        string $statusSlug,
        User $actor,
        string $event,
        array $metadata = []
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
    }
}
