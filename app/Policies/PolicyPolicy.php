<?php

namespace App\Policies;

use App\Models\Policy;
use App\Models\User;
use App\Services\PolicyVisibility;

class PolicyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->userRole !== null;
    }

    public function view(User $user, Policy $policy): bool
    {
        return PolicyVisibility::canView($user, $policy);
    }

    public function create(User $user): bool
    {
        // Only plain `user` accounts author policies. Reviewer and admin
        // roles act on policies at their stage / oversee them, they do
        // not create their own.
        return $user->hasRole('user');
    }

    public function update(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['draft', 'revision_requested', 'rejected'], true)
            && !$this->isPublishedReviewCycle($policy);
    }

    public function submit(User $user, Policy $policy): bool
    {
        if ($policy->owner_id !== $user->id) {
            return false;
        }

        if (in_array($policy->status?->slug, ['draft', 'revision_requested', 'rejected'], true)) {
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
            return PolicyVisibility::isAssignedSponsor($user, $policy);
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
        return $user->isAdmin();
    }

    public function delete(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['draft', 'revision_requested', 'rejected'], true)
            && !$this->isPublishedReviewCycle($policy);
    }

    private function isPublishedReviewCycle(Policy $policy): bool
    {
        $version = $policy->relationLoaded('currentVersion')
            ? $policy->getRelation('currentVersion')
            : $policy->currentVersion;

        return $version !== null && $version->review_type !== null;
    }

    private function isPolicyReviewer(User $user, string $roleSlug): bool
    {
        return $user->hasRole($roleSlug);
    }

}
