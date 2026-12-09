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
            && in_array($policy->status?->slug, ['draft', 'revision_requested'], true);
    }

    public function submit(User $user, Policy $policy): bool
    {
        return $policy->owner_id === $user->id
            && in_array($policy->status?->slug, ['draft', 'revision_requested'], true);
    }

    public function approve(User $user, Policy $policy): bool
    {
        if ($policy->owner_id === $user->id) {
            return false;
        }

        $role = $user->userRole?->name;

        if ($policy->status?->slug === 'sponsor_review') {
            return in_array($role, ['support1', 'support2', 'executive', 'admin', 'super-admin'], true);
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
            && in_array($policy->status?->slug, ['draft', 'revision_requested'], true);
    }

    private function isExecutive(User $user): bool
    {
        return in_array($user->userRole?->name, ['executive', 'admin', 'super-admin'], true);
    }

    private function isPolicyReviewer(User $user, string $groupSlug): bool
    {
        if ($user->relationLoaded('policyReviewerGroups')) {
            return $user->policyReviewerGroups->contains('slug', $groupSlug);
        }

        return $user->policyReviewerGroups()->where('slug', $groupSlug)->exists();
    }
}
