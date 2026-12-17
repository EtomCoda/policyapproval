<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * One place for "which policies can this user see".
 * Used by the policy list, the due-for-review list and the view policy check.
 */
class PolicyVisibility
{
    public const SCOPES = ['mine', 'department', 'review'];

    // Owners still edit these. They must not appear as department policies.
    public const UNSUBMITTED_STATUSES = ['draft', 'revision_requested', 'rejected'];

    // Stages a role can act on.
    public const REVIEW_STATUSES = [
        'assurance' => ['assurance_compliance_review'],
        'management' => ['management_review', 'approved'],
    ];

    public static function apply(Builder $query, User $user, ?string $scope = null): Builder
    {
        if (! $user->isAdmin()) {
            $query->where(function (Builder $visible) use ($user) {
                $visible->where('policies.owner_id', $user->id);

                if ($user->hasRole('sponsor')) {
                    if ($user->department_id !== null) {
                        $visible->orWhere(function (Builder $department) use ($user) {
                            $department->where('policies.department_id', $user->department_id)
                                ->whereHas('status', fn (Builder $status) =>
                                    $status->whereNotIn('slug', self::UNSUBMITTED_STATUSES)
                                );
                        });
                    }

                    $visible->orWhere(function (Builder $assigned) use ($user) {
                        $assigned->whereHas('status', fn (Builder $status) =>
                            $status->where('slug', 'sponsor_review')
                        )->whereHas('currentVersion', fn (Builder $version) =>
                            $version->where('sponsor_id', $user->id)
                        );
                    });

                    $visible->orWhereHas('versions.approvals', fn (Builder $approval) =>
                        $approval->where('approver_id', $user->id)
                            ->where('stage', 'sponsor')
                    );
                }

                if ($user->hasRole('assurance')) {
                    $visible->orWhereHas('status', fn (Builder $status) =>
                        $status->whereIn('slug', self::REVIEW_STATUSES['assurance'])
                    );
                    $visible->orWhereHas('versions.approvals', fn (Builder $approval) =>
                        $approval->where('approver_id', $user->id)
                            ->where('stage', 'assurance_compliance')
                    );
                }

                if ($user->hasRole('management')) {
                    $visible->orWhereHas('status', fn (Builder $status) =>
                        $status->whereIn('slug', self::REVIEW_STATUSES['management'])
                    );
                    $visible->orWhereHas('versions.approvals', fn (Builder $approval) =>
                        $approval->where('approver_id', $user->id)
                            ->where('stage', 'management')
                    );
                }
            });
        }

        if ($scope === 'mine') {
            $query->where('policies.owner_id', $user->id);
        } elseif ($scope === 'department') {
            if ($user->department_id === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('policies.department_id', $user->department_id);
            }
        } elseif ($scope === 'review') {
            $statuses = [];
            if ($user->isAdmin()) {
                $statuses = ['sponsor_review', 'assurance_compliance_review', 'management_review'];
            } else {
                if ($user->hasRole('assurance')) {
                    $statuses = array_merge($statuses, self::REVIEW_STATUSES['assurance']);
                }
                if ($user->hasRole('management')) {
                    $statuses = array_merge($statuses, self::REVIEW_STATUSES['management']);
                }
            }

            $hasSponsorAssignment = $user->hasRole('sponsor');

            if ($statuses === [] && !$hasSponsorAssignment) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function (Builder $review) use ($statuses, $hasSponsorAssignment, $user) {
                    if ($statuses !== []) {
                        $review->whereHas('status', fn (Builder $status) =>
                            $status->whereIn('slug', array_values(array_unique($statuses)))
                        );
                    }

                    if ($hasSponsorAssignment) {
                        $review->orWhere(function (Builder $assigned) use ($user) {
                            $assigned->whereHas('status', fn (Builder $status) =>
                                $status->where('slug', 'sponsor_review')
                            )->whereHas('currentVersion', fn (Builder $version) =>
                                $version->where('sponsor_id', $user->id)
                            );
                        });
                    }
                });
            }
        }

        return $query;
    }

    public static function canView(User $user, Policy $policy): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $policy->owner_id === (int) $user->id) {
            return true;
        }

        $status = $policy->status?->slug;

        if ($user->hasRole('sponsor')) {
            if ($status === 'sponsor_review' && self::isAssignedSponsor($user, $policy)) {
                return true;
            }

            if ($user->department_id !== null
                && $policy->department_id !== null
                && (int) $policy->department_id === (int) $user->department_id
                && ! in_array($status, self::UNSUBMITTED_STATUSES, true)) {
                return true;
            }

            if (self::hasVoted($user, $policy, 'sponsor')) {
                return true;
            }
        }

        if ($user->hasRole('assurance')
            && ($status === 'assurance_compliance_review'
                || self::hasVoted($user, $policy, 'assurance_compliance'))) {
            return true;
        }

        if ($user->hasRole('management')
            && (in_array($status, self::REVIEW_STATUSES['management'], true)
                || self::hasVoted($user, $policy, 'management'))) {
            return true;
        }

        return false;
    }

    public static function isAssignedSponsor(User $user, Policy $policy): bool
    {
        $version = $policy->relationLoaded('currentVersion')
            ? $policy->getRelation('currentVersion')
            : $policy->currentVersion;

        return $version !== null && (int) $version->sponsor_id === (int) $user->id;
    }

    private static function hasVoted(User $user, Policy $policy, string $stage): bool
    {
        return PolicyApproval::query()
            ->where('approver_id', $user->id)
            ->where('stage', $stage)
            ->whereHas('policyVersion', fn (Builder $version) =>
                $version->where('policy_id', $policy->id)
            )
            ->exists();
    }
}
