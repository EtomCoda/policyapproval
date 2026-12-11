<?php

namespace App\Policies;

use App\Models\Policy;
use App\Models\User;

class PolicyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->userRole !== null;
    }

    public function view(User $user, Policy $policy): bool
    {
        if ($this->isExecutive($user)) {
            return true;
        }

        if ((int) $policy->owner_id === (int) $user->id) {
            return true;
        }

        if ($policy->department_id === $user->department_id) {
            return true;
        }

        return match ($policy->status?->slug) {
            'sponsor_review' => $this->isAssignedSponsor($user, $policy),
            'assurance_compliance_review' => $this->isPolicyReviewer($user, 'assurance'),
            'management_review' => $this->isPolicyReviewer($user, 'management'),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->userRole !== null;
    }

    public function update(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['draft', 'revision_requested'], true)
            && !$this->isPublishedReviewCycle($policy);
    }

    public function submit(User $user, Policy $policy): bool
    {
        if ($policy->owner_id !== $user->id) {
            return false;
        }

        if (in_array($policy->status?->slug, ['draft', 'revision_requested'], true)) {
            return true;
        }

        return in_array($policy->status?->slug, ['published', 'review_due'], true)
            && $policy->versions()
                ->whereNotNull('review_type')
                ->whereNull('submitted_at')
                ->exists();
    }

    public function startReview(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['published', 'review_due'], true);
    }

    public function updateReviewDraft(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, [
                'published',
                'review_due',
                'revision_requested',
            ], true)
            && $this->isPublishedReviewCycle($policy);
    }

    public function approve(User $user, Policy $policy): bool
    {
        if ($policy->owner_id === $user->id) {
            return false;
        }

        if ($policy->status?->slug === 'sponsor_review') {
            return $this->isAssignedSponsor($user, $policy);
        }

        if ($policy->status?->slug === 'assurance_compliance_review') {
            return $this->isPolicyReviewer($user, 'assurance');
        }

        if ($policy->status?->slug === 'management_review') {
            return $this->isPolicyReviewer($user, 'management');
        }

        return false;
    }

    public function requestRevision(User $user, Policy $policy): bool
    {
        return $this->approve($user, $policy);
    }

    public function reject(User $user, Policy $policy): bool
    {
        return $this->approve($user, $policy);
    }

    public function publish(User $user, Policy $policy): bool
    {
        return $policy->status?->slug === 'approved'
            && $this->isPolicyReviewer($user, 'management');
    }

    public function archive(User $user, Policy $policy): bool
    {
        return $this->isExecutive($user);
    }

    public function delete(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['draft', 'revision_requested'], true)
            && !$this->isPublishedReviewCycle($policy);
    }

    private function isExecutive(User $user): bool
    {
        return in_array($user->userRole?->name, ['executive', 'admin', 'super-admin'], true);
    }

    private function isPublishedReviewCycle(Policy $policy): bool
    {
        $version = $policy->relationLoaded('currentVersion')
            ? $policy->getRelation('currentVersion')
            : $policy->currentVersion;

        return $version !== null && $version->review_type !== null;
    }

    private function isPolicyReviewer(User $user, string $groupSlug): bool
    {
        if ($user->relationLoaded('policyReviewerGroups')) {
            return $user->policyReviewerGroups->contains('slug', $groupSlug);
        }

        return $user->policyReviewerGroups()->where('slug', $groupSlug)->exists();
    }

    private function isAssignedSponsor(User $user, Policy $policy): bool
    {
        $version = $policy->relationLoaded('currentVersion')
            ? $policy->getRelation('currentVersion')
            : $policy->currentVersion;

        return $version !== null && (int) $version->sponsor_id === (int) $user->id;
    }
}
