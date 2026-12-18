<?php

namespace App\Http\Resources;

use App\Models\PolicyApproval;
use App\Policies\PolicyPolicy;
use App\Services\PolicyWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Canonical policy shape consumed by the React app.
 *
 * `actions` and `vote_counts` are computed server-side from the same
 * policy/workflow rules that enforce the transitions, so the frontend
 * never re-implements assignment or quorum logic.
 */
class PolicyResource extends JsonResource
{
    private const STAGE_TO_STATUS = [
        'sponsor' => 'sponsor_review',
        'assurance_compliance' => 'assurance_compliance_review',
        'management' => 'management_review',
    ];

    public function toArray(Request $request): array
    {
        $user = $request->user();
        $statusSlug = $this->status?->slug;
        $stageInfo = PolicyWorkflow::stageForStatus($statusSlug);
        $currentVersion = $this->resource->relationLoaded('currentVersion')
            ? $this->currentVersion
            : $this->currentVersion()->first();

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'policy_code' => $this->policy_code,
            'title' => $this->title,
            'summary' => $this->summary,
            'content' => $this->content,
            'owner_id' => $this->owner_id,
            'department_id' => $this->department_id,
            'category_id' => $this->category_id,
            'status_id' => $this->status_id,
            'status' => $this->status ? [
                'id' => $this->status->id,
                'slug' => $this->status->slug,
                'name' => $this->status->name,
            ] : null,
            'owner' => $this->owner ? [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
            ] : null,
            'department' => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->name,
            ] : null,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'parent_id' => $this->category->parent_id,
            ] : null,
            'policy_type_id' => $this->policy_type_id,
            'policy_type' => $this->policyType ? [
                'id' => $this->policyType->id,
                'name' => $this->policyType->name,
                'slug' => $this->policyType->slug,
            ] : null,
            'effective_date' => $this->effective_date?->toDateString(),
            'review_date' => $this->review_date?->toDateString(),
            'archived_at' => $this->archived_at?->toDateString(),
            'current_stage' => $stageInfo['status'] ?? $this->lastDecisionStageStatus($currentVersion),
            'last_decision_stage' => $this->lastDecisionStage($currentVersion),
            'assigned_sponsor_id' => $currentVersion?->sponsor_id,
            'vote_counts' => $user ? app(PolicyWorkflow::class)->voteCountsForCurrentStage($this->resource) : null,
            'actions' => $user ? $this->actionsFor($user, $statusSlug) : null,
            'current_version' => $currentVersion ? new PolicyVersionResource($currentVersion) : null,
            'published_version' => $this->publishedVersion ? new PolicyVersionResource($this->publishedVersion) : null,
            'versions' => $this->whenLoaded('versions', fn () => PolicyVersionResource::collection($this->versions)),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'uploaded_by' => $attachment->uploaded_by,
                'created_at' => $attachment->created_at,
            ])),
            'audit_events' => $this->whenLoaded('auditEvents', fn () => $this->auditEvents->map(fn ($event) => [
                'id' => $event->id,
                'event' => $event->event,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'metadata' => $event->metadata,
                'comment' => $event->metadata['comment'] ?? $event->metadata['comments'] ?? null,
                'actor' => $event->relationLoaded('actor') && $event->actor ? [
                    'id' => $event->actor->id,
                    'name' => $event->actor->name,
                ] : null,
                'created_at' => $event->created_at,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function actionsFor($user, ?string $statusSlug): array
    {
        $policy = app(PolicyPolicy::class);
        $hasVoted = $this->hasVotedAtCurrentStage($user);
        // PolicyPolicy checks role/stage; a reviewer who already voted at
        // this stage would be rejected by the workflow, so exclude them.
        $canDecide = $policy->approve($user, $this->resource) && !$hasVoted;

        return [
            'can_view' => $policy->view($user, $this->resource),
            'can_edit' => $policy->update($user, $this->resource),
            'can_delete' => $policy->delete($user, $this->resource),
            'can_submit' => $policy->submit($user, $this->resource),
            'can_start_review' => $policy->startReview($user, $this->resource),
            'can_update_review_draft' => $policy->updateReviewDraft($user, $this->resource),
            'can_approve' => $canDecide,
            'can_reject' => $canDecide,
            'can_request_revision' => $canDecide,
            'can_publish' => $policy->publish($user, $this->resource),
            'can_archive' => $policy->archive($user, $this->resource)
                && in_array($statusSlug, ['published', 'approved', 'rejected'], true),
            'can_upload_attachment' => $policy->update($user, $this->resource)
                || $policy->updateReviewDraft($user, $this->resource),
            'has_voted' => $hasVoted,
        ];
    }

    private function hasVotedAtCurrentStage($user): bool
    {
        $stageInfo = PolicyWorkflow::stageForStatus($this->status?->slug);

        if ($stageInfo === null) {
            return false;
        }

        $version = $this->resource->relationLoaded('currentVersion')
            ? $this->currentVersion
            : $this->currentVersion()->first();

        if (! $version) {
            return false;
        }

        if ($version->relationLoaded('approvals')) {
            return $version->approvals->contains(
                fn ($approval) => (int) $approval->approver_id === (int) $user->id
                    && $approval->stage === $stageInfo['stage']
            );
        }

        return PolicyApproval::query()
            ->where('policy_version_id', $version->id)
            ->where('stage', $stageInfo['stage'])
            ->where('approver_id', $user->id)
            ->exists();
    }

    private function lastDecisionStage($currentVersion): ?string
    {
        if (! $currentVersion) {
            return null;
        }

        if ($currentVersion->relationLoaded('approvals') && $currentVersion->approvals->isNotEmpty()) {
            return $currentVersion->approvals
                ->sortByDesc('decided_at')
                ->first()->stage;
        }

        return PolicyApproval::query()
            ->where('policy_version_id', $currentVersion->id)
            ->latest('decided_at')
            ->value('stage');
    }

    private function lastDecisionStageStatus($currentVersion): ?string
    {
        $stage = $this->lastDecisionStage($currentVersion);

        return $stage ? (self::STAGE_TO_STATUS[$stage] ?? null) : null;
    }
}
