<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyStageTracker;
use App\Models\User;
use App\Notifications\PolicyWorkflowNotification as N;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class PolicyNotificationService
{
    /** Review stages (status slugs) that have a tier waiting on them. */
    private const REVIEW_STAGES = ['sponsor_review', 'assurance_compliance_review', 'management_review'];

    /** Status slug => value stored in policy_approvals.stage */
    private const APPROVAL_STAGE_KEYS = [
        'sponsor_review'              => 'sponsor',
        'assurance_compliance_review' => 'assurance_compliance',
        'management_review'           => 'management',
    ];

    /**
     * Call this right after a policy's status has changed (inside or just after the workflow transaction).
     * $comment = reviewer comment (revision / rejection), $actor = user who acted.
     */
    public function handleTransition(Policy $policy, string $toSlug, ?User $actor = null, ?string $comment = null): void
    {
        $previousStage = $this->closeOpenTrackers($policy);
        $base = ['actor' => $actor?->name, 'comment' => $comment, 'stage' => $previousStage];

        if (in_array($toSlug, self::REVIEW_STAGES, true)) {
            PolicyStageTracker::create([
                'policy_id'  => $policy->id,
                'stage_slug' => $toSlug,
                'entered_at' => now(),
            ]);

            $this->send($this->recipientsForStage($policy, $toSlug), $policy, N::REVIEW_REQUESTED, ['stage' => $toSlug] + $base);
            return;
        }

        $type = match ($toSlug) {
            'revision_requested' => N::REVISION_REQUESTED,
            'rejected'           => N::REJECTED,
            // 'approved' is transient: management approval publishes immediately, so only 'published' notifies.
            'published'          => N::PUBLISHED,
            default              => null,
        };

        if ($type && $policy->owner) {
            $this->send(collect([$policy->owner]), $policy, $type, $base);
        }
    }

    /** Run daily by the scheduler. Sends weekly reminders and the repeating escalation. */
    public function processReminders(): array
    {
        $interval    = (int) config('policy_notifications.reminder_interval_days', 7);
        $escalateAt  = (int) config('policy_notifications.escalation_after_days', 30);
        $repeatAfter = (int) config('policy_notifications.escalation_repeat_days', 14);
        $stats = ['reminders' => 0, 'escalations' => 0];

        PolicyStageTracker::open()
            ->with(['policy.owner', 'policy.department', 'policy.currentVersion', 'policy.status'])
            ->get()
            ->each(function (PolicyStageTracker $t) use ($interval, $escalateAt, $repeatAfter, &$stats) {
                $policy = $t->policy;

                // Policy was deleted or moved on without us being told: close the tracker.
                if (! $policy || $policy->status?->slug !== $t->stage_slug) {
                    $t->update(['resolved_at' => now()]);
                    return;
                }

                $days = (int) abs($t->entered_at->diffInDays(now()));

                // Weekly reminder to approvers who haven't acted yet (continues after escalation).
                $nextReminder = ($t->last_reminded_at ?? $t->entered_at)->copy()->addDays($interval);
                if (now()->greaterThanOrEqualTo($nextReminder)) {
                    $this->send($this->pendingApprovers($policy, $t->stage_slug), $policy, N::REMINDER,
                        ['stage' => $t->stage_slug, 'days' => $days]);
                    $t->update(['last_reminded_at' => now(), 'reminder_count' => $t->reminder_count + 1]);
                    $stats['reminders']++;
                }

                // Escalate to the next tier after 30 days, then again every 14 days while still not actioned.
                // escalated_at always holds the time of the most recent escalation.
                $escalationDueAt = $t->escalated_at
                    ? $t->escalated_at->copy()->addDays($repeatAfter)
                    : $t->entered_at->copy()->addDays($escalateAt);

                if (now()->greaterThanOrEqualTo($escalationDueAt)) {
                    $this->send($this->escalationRecipients($policy, $t->stage_slug), $policy, N::ESCALATION,
                        ['stage' => $t->stage_slug, 'days' => $days]);
                    $t->update(['escalated_at' => now()]);
                    $stats['escalations']++;
                }
            });

        return $stats;
    }

    /**
     * Approvals needed for the policy to move on from this stage (75% of eligible approvers, rounded up).
     * The approve logic in PolicyWorkflow should use this so the threshold and the people we notify never drift apart.
     */
    public function requiredApprovals(Policy $policy, string $stage): int
    {
        $eligible = $this->recipientsForStage($policy, $stage)->count();

        return max(1, (int) ceil($eligible * (float) config('policy_notifications.approval_threshold', 0.75)));
    }

    /** Eligible approvers who have not yet approved at this stage (they are the ones reminded). */
    public function pendingApprovers(Policy $policy, string $stage): Collection
    {
        $acted = $this->userIdsWhoActed($policy, $stage);

        return $this->recipientsForStage($policy, $stage)
            ->reject(fn (User $u) => in_array((int) $u->id, $acted, true))
            ->values();
    }

    /** @return int[] IDs of users who already approved this stage of the policy's current version. */
    public function userIdsWhoActed(Policy $policy, string $stage): array
    {
        $version = $policy->currentVersion()->first();

        if (! $version) {
            return [];
        }

        return PolicyApproval::where('policy_version_id', $version->id)
            ->where('stage', self::APPROVAL_STAGE_KEYS[$stage] ?? $stage)
            ->where('decision', 'approved')
            ->whereNotNull('approver_id')
            ->pluck('approver_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function recipientsForStage(Policy $policy, string $stage): Collection
    {
        $users = match ($stage) {
            'sponsor_review'              => $this->sponsors($policy),
            'assurance_compliance_review' => $this->reviewers('assurance'),
            'management_review'           => $this->reviewers('management'),
            default                       => collect(),
        };

        // The owner can't approve their own policy, so don't notify them as a reviewer.
        return $users->reject(fn (User $u) => (int) $u->id === (int) $policy->owner_id)->unique('id')->values();
    }

    public function escalationRecipients(Policy $policy, string $stage): Collection
    {
        return match ($stage) {
            'sponsor_review'              => $this->reviewers('assurance'),
            'assurance_compliance_review' => $this->reviewers('management'),
            'management_review'           => $this->admins(),
            default                       => collect(),
        };
    }

    /**
     * All sponsors in the policy's department: members of the 'eligible-sponsors' reviewer group whose
     * department matches, plus the sponsor chosen at submit (versions.sponsor_id).
     */
    private function sponsors(Policy $policy): Collection
    {
        $departmentId = $policy->department_id ?? $policy->owner?->department_id;
        $ids = [];

        if ($departmentId) {
            $ids = User::where('department_id', $departmentId)
                ->whereHas('policyReviewerGroups', fn ($q) => $q->where('slug', 'eligible-sponsors'))
                ->pluck('id')
                ->all();
        }

        if ($sponsorId = $policy->currentVersion()->first()?->sponsor_id) {
            $ids[] = $sponsorId;
        }

        return User::whereIn('id', array_unique($ids))->get();
    }

    private function reviewers(string $groupSlug): Collection
    {
        return User::whereHas('policyReviewerGroups', fn ($q) => $q->where('slug', $groupSlug))->get();
    }

    private function admins(): Collection
    {
        return User::whereHas('userRole', fn ($q) => $q->where('is_admin', true)
            ->orWhereIn('name', ['admin', 'super-admin']))->get();
    }

    private function closeOpenTrackers(Policy $policy): ?string
    {
        $open = PolicyStageTracker::open()->where('policy_id', $policy->id)->get();
        $previous = $open->last()?->stage_slug;
        $open->each->update(['resolved_at' => now()]);

        return $previous;
    }

    private function send(Collection $recipients, Policy $policy, string $type, array $context): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new N($policy, $type, $context));
    }
}