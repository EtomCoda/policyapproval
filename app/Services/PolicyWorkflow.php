<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyStatus;
use App\Models\PolicyVersion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PolicyWorkflow
{
    public function startReview(Policy $policy, User $actor, string $reviewType): PolicyVersion
    {
        if ((int) $policy->owner_id !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'owner_id' => 'Only the policy owner can start a policy review.',
            ]);
        }

        if (!in_array($reviewType, ['scheduled_review', 'early_update'], true)) {
            throw ValidationException::withMessages([
                'review_type' => 'Choose a scheduled review or an early update.',
            ]);
        }

        return DB::transaction(function () use ($policy, $actor, $reviewType) {
            $policy = Policy::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($policy->id);

            if (!in_array($policy->status?->slug, ['published', 'review_due'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only published policies can start a review or early update.',
                ]);
            }

            if ($reviewType === 'scheduled_review'
                && (!$policy->review_date || $policy->review_date->gt(now()->addDays(30)->toDateString()))) {
                throw ValidationException::withMessages([
                    'review_type' => 'A scheduled review can only start within 30 days of its review date.',
                ]);
            }

            if ($policy->versions()
                ->whereNotNull('review_type')
                ->whereNull('submitted_at')
                ->exists()) {
                throw ValidationException::withMessages([
                    'version' => 'An editable policy review version already exists.',
                ]);
            }

            $publishedVersion = $policy->publishedVersion;
            $version = $policy->versions()->create([
                'version_number' => ((int) $policy->versions()->max('version_number')) + 1,
                'title' => $publishedVersion?->title ?? $policy->title,
                'summary' => $publishedVersion?->summary ?? $policy->summary,
                'content' => $publishedVersion?->content ?? $policy->content,
                'change_summary' => $reviewType === 'scheduled_review'
                    ? 'Scheduled policy review'
                    : 'Early policy update',
                'review_type' => $reviewType,
                'based_on_version_id' => $publishedVersion?->id,
            ]);

            $policy->auditEvents()->create([
                'actor_id' => $actor->id,
                'event' => 'review_started',
                'from_status' => $policy->status?->slug,
                'to_status' => $policy->status?->slug,
                'metadata' => [
                    'review_type' => $reviewType,
                    'version_number' => $version->version_number,
                    'based_on_version_id' => $version->based_on_version_id,
                ],
            ]);

            return $version->fresh(['basedOnVersion']);
        });
    }

    public function updateReviewDraft(Policy $policy, User $actor, array $attributes): PolicyVersion
    {
        if ((int) $policy->owner_id !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'owner_id' => 'Only the policy owner can edit a policy review version.',
            ]);
        }

        return DB::transaction(function () use ($policy, $actor, $attributes) {
            $policy = Policy::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($policy->id);
            $status = $policy->status?->slug;
            $version = $policy->versions()->latest('version_number')->first();

            if ($status === 'revision_requested'
                && $version?->review_type !== null
                && $version->submitted_at !== null) {
                $version = $policy->versions()->create([
                    'version_number' => ((int) $policy->versions()->max('version_number')) + 1,
                    'title' => $version->title,
                    'summary' => $version->summary,
                    'content' => $version->content,
                    'change_summary' => 'Revision after review feedback',
                    'review_type' => $version->review_type,
                    'based_on_version_id' => $version->id,
                ]);
            } elseif (!in_array($status, ['published', 'review_due', 'revision_requested'], true)
                || $version?->review_type === null
                || $version->submitted_at !== null) {
                throw ValidationException::withMessages([
                    'status' => 'There is no editable published-policy review version.',
                ]);
            }

            $version->fill($attributes);
            $version->save();

            $policy->auditEvents()->create([
                'actor_id' => $actor->id,
                'event' => 'review_draft_updated',
                'from_status' => $status,
                'to_status' => $status,
                'metadata' => ['version_number' => $version->version_number],
            ]);

            return $version->fresh(['basedOnVersion']);
        });
    }

    public function submit(Policy $policy, User $actor, User $sponsor): Policy
    {
        if ((int) $policy->owner_id !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'owner_id' => 'Only the policy owner can submit a policy.',
            ]);
        }
        $this->ensureActorIsNotOwner($policy, $sponsor);
        $this->ensureActorIsPolicyReviewer($sponsor, 'sponsor');

        return DB::transaction(function () use ($policy, $actor, $sponsor) {
            $policy = Policy::query()
                ->lockForUpdate()
                ->findOrFail($policy->id);
            $policy->load('status');

            $status = $policy->status?->slug;
            $reviewDraft = $policy->versions()
                ->whereNotNull('review_type')
                ->whereNull('submitted_at')
                ->latest('version_number')
                ->first();

            if ($reviewDraft && in_array($status, [
                'published',
                'review_due',
                'revision_requested',
            ], true)) {
                $reviewDraft->update([
                    'submitted_by' => $actor->id,
                    'sponsor_id' => $sponsor->id,
                    'submitted_at' => now(),
                ]);

                $this->transition(
                    $policy,
                    'sponsor_review',
                    $actor,
                    'submitted',
                    [
                        'version_number' => $reviewDraft->version_number,
                        'review_type' => $reviewDraft->review_type,
                        'based_on_version_id' => $reviewDraft->based_on_version_id,
                    ]
                );

                return $policy->fresh(['status', 'versions.sponsor', 'owner', 'department', 'category']);
            }

            if (!in_array($status, ['draft', 'revision_requested', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only a draft, revision-requested, rejected, or editable review version can be submitted.',
                ]);
            }

            $versionNumber = ((int) $policy->versions()->max('version_number')) + 1;

            $policy->versions()->create([
                'version_number' => $versionNumber,
                'title' => $policy->title,
                'summary' => $policy->summary,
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
            $this->transition(
                $policy,
                'revision_requested',
                $actor,
                'revision_requested',
                ['stage' => $stage],
                $comments
            );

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
                array_merge(['stage' => $stage], $voteCounts ?? []),
                $comments
            );

            return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
        });
    }

    public function publish(Policy $policy, User $actor, ?string $effectiveDate = null, ?string $reviewDate = null): Policy
    {
        $this->ensureActorIsPolicyReviewer($actor, 'management');

        return DB::transaction(function () use ($policy, $actor, $effectiveDate, $reviewDate) {
            $policy = Policy::query()->with('status')->lockForUpdate()->findOrFail($policy->id);

            if ($policy->status?->slug !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Only approved policies can be published.',
                ]);
            }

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
        $policy->update([
            'title' => $currentVersion->title,
            'summary' => $currentVersion->summary,
            'content' => $currentVersion->content,
        ]);
        $currentVersion->update(['published_at' => $publishedAt]);

        $this->transition($policy, 'published', $actor, 'published', [
            'effective_date' => $effective->toDateString(),
            'review_date' => $review->toDateString(),
            'version_number' => $currentVersion->version_number,
            'review_type' => $currentVersion->review_type,
            'based_on_version_id' => $currentVersion->based_on_version_id,
        ]);

        return $policy->fresh(['status', 'versions.approvals', 'owner', 'department', 'category']);
    }

    public function archive(Policy $policy, User $actor): Policy
    {
        return DB::transaction(function () use ($policy, $actor) {
            $policy = Policy::query()->with('status')->lockForUpdate()->findOrFail($policy->id);

            if (!in_array($policy->status?->slug, ['published', 'approved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This policy cannot be archived from its current status.',
                ]);
            }

            $policy->update(['archived_at' => now()->toDateString()]);
            $this->transition($policy, 'archived', $actor, 'archived');

            return $policy->fresh(['status', 'versions', 'owner', 'department', 'category']);
        });
    }

    /**
     * Canonical stage map for a status slug. `submitted` is a legacy
     * alias: submitting a policy lands directly in `sponsor_review`.
     *
     * @return array{status:string,stage:string,group_role:?string,next_status:string}|null
     */
    public static function stageForStatus(?string $status): ?array
    {
        return match ($status) {
            'sponsor_review', 'submitted' => [
                'status' => 'sponsor_review',
                'stage' => 'sponsor',
                'group_role' => null,
                'next_status' => 'assurance_compliance_review',
            ],
            'assurance_compliance_review' => [
                'status' => 'assurance_compliance_review',
                'stage' => 'assurance_compliance',
                'group_role' => 'assurance',
                'next_status' => 'management_review',
            ],
            'management_review' => [
                'status' => 'management_review',
                'stage' => 'management',
                'group_role' => 'management',
                'next_status' => 'approved',
            ],
            default => null,
        };
    }

    /**
     * Vote progress for the policy's current stage, or null when the
     * policy is not awaiting a group vote (sponsor stage / resting states).
     */
    public function voteCountsForCurrentStage(Policy $policy): ?array
    {
        $info = self::stageForStatus($policy->status?->slug);

        if ($info === null || $info['group_role'] === null) {
            return null;
        }

        return $this->groupVoteCounts($policy, $info['stage'], $info['group_role'])
            + ['stage' => $info['stage']];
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

    private function ensureActorIsPolicyReviewer(User $actor, string $roleSlug): void
    {
        if (!$actor->hasRole($roleSlug)) {
            throw ValidationException::withMessages([
                'approver_id' => 'You do not have the user role required for this policy stage.',
            ]);
        }
    }

    private function reviewStage(?string $status): array
    {
        $info = self::stageForStatus($status);

        if ($info === null) {
            throw ValidationException::withMessages([
                'status' => 'This policy is not awaiting review.',
            ]);
        }

        return [$info['stage'], $info['group_role'], $info['next_status']];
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
        // Prefer the already-eager-loaded current version (list/detail
        // responses load it with approvals) to avoid per-policy queries
        // when serializing up to 100 policies. Write paths lock a fresh
        // Policy without relations and fall through to the queries below.
        $currentVersion = $policy->relationLoaded('currentVersion') ? $policy->currentVersion : null;
        $versionId = $currentVersion?->id
            ?? $policy->versions()->latest('version_number')->value('id');

        // Group sizes change rarely; a 60-second cache keeps list/index
        // responses (which compute vote counts per policy) cheap.
        $groupSize = Cache::remember(
            "policy_review_group_size_{$groupSlug}",
            60,
            fn () => User::query()
                ->whereHas('userRole', fn ($query) => $query->where('name', $groupSlug))
                ->count()
        );
        // Assurance & Compliance decides as a department: a single
        // approval (or rejection) from any assurance member settles the
        // stage — no group vote.
        // Management Board: a fixed number of distinct approvals, set by
        // POLICY_MANAGEMENT_APPROVAL_VOTES (config
        // app.policy_management_approval_votes, default 2). The effective
        // requirement is capped at the current board size so a board
        // smaller than the configured value can still publish (all of its
        // members must then agree).
        if ($groupSlug === 'assurance') {
            $requiredVotes = 1;
        } elseif ($groupSlug === 'management') {
            $configured = max(1, (int) config('app.policy_management_approval_votes', 2));
            $requiredVotes = $groupSize > 0 ? min($configured, $groupSize) : $configured;
        } else {
            $requiredVotes = $groupSize <= 1
                ? 1
                : max(2, (int) floor($groupSize * 0.75));
        }
        if ($currentVersion && $currentVersion->relationLoaded('approvals')) {
            $approvals = $currentVersion->approvals
                ->where('stage', $stage)
                ->where('decision', 'approved')
                ->pluck('approver_id')
                ->unique()
                ->count();
            $rejections = $currentVersion->approvals
                ->where('stage', $stage)
                ->where('decision', 'rejected')
                ->pluck('approver_id')
                ->unique()
                ->count();
        } else {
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
        }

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
            'metadata' => $comments !== null && $comments !== ''
                ? array_merge($metadata, ['comment' => $comments])
                : $metadata,
        ]);

        $policy->setRelation('status', $status);
        app(PolicyNotificationService::class)->handleTransition($policy, $statusSlug, $actor, $comments);
    }
}
