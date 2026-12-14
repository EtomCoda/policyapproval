<?php

namespace App\Services;

use App\Models\Policy;
use App\Models\PolicyApproval;
use App\Models\PolicyStageTracker;
use App\Models\User;
use App\Notifications\PolicyWorkflowNotification as PolicyNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class PolicyNotificationService
{
    private const REVIEW_STAGES = [
        'sponsor_review',
        'assurance_compliance_review',
        'management_review',
    ];

    private const APPROVAL_STAGES = [
        'sponsor_review' => 'sponsor',
        'assurance_compliance_review' => 'assurance_compliance',
        'management_review' => 'management',
    ];

    public function handleTransition(
        Policy $policy,
        string $toSlug,
        ?User $actor = null,
        ?string $comment = null
    ): void {
        $previousStage = $this->closeOpenTrackers($policy);
        $context = [
            'actor' => $actor?->name,
            'comment' => $comment,
            'stage' => $previousStage,
        ];

        if (in_array($toSlug, self::REVIEW_STAGES, true)) {
            PolicyStageTracker::create([
                'policy_id' => $policy->id,
                'stage_slug' => $toSlug,
                'entered_at' => now(),
            ]);

            $this->send(
                $this->recipientsForStage($policy, $toSlug),
                $policy,
                PolicyNotification::REVIEW_REQUESTED,
                ['stage' => $toSlug] + $context
            );

            return;
        }

        $type = match ($toSlug) {
            'revision_requested' => PolicyNotification::REVISION_REQUESTED,
            'rejected' => PolicyNotification::REJECTED,
            'published' => PolicyNotification::PUBLISHED,
            default => null,
        };

        if ($type && $policy->owner) {
            $this->send(collect([$policy->owner]), $policy, $type, $context);
        }
    }

    public function processReminders(): array
    {
        $interval = (int) config('policy_notifications.reminder_interval_days', 7);
        $escalateAt = (int) config('policy_notifications.escalation_after_days', 30);
        $repeatAfter = (int) config('policy_notifications.escalation_repeat_days', 14);
        $stats = ['reminders' => 0, 'escalations' => 0];

        PolicyStageTracker::open()
            ->with(['policy.owner', 'policy.department', 'policy.status', 'policy.currentVersion'])
            ->get()
            ->each(function (PolicyStageTracker $tracker) use ($interval, $escalateAt, $repeatAfter, &$stats) {
                $policy = $tracker->policy;
                if (! $policy || $policy->status?->slug !== $tracker->stage_slug) {
                    $tracker->update(['resolved_at' => now()]);

                    return;
                }

                $days = (int) abs($tracker->entered_at->diffInDays(now()));
                $nextReminder = ($tracker->last_reminded_at ?? $tracker->entered_at)
                    ->copy()
                    ->addDays($interval);

                if (now()->greaterThanOrEqualTo($nextReminder)) {
                    $recipients = $this->pendingApprovers($policy, $tracker->stage_slug);
                    $this->send($recipients, $policy, PolicyNotification::REMINDER, [
                        'stage' => $tracker->stage_slug,
                        'days' => $days,
                    ]);

                    if ($recipients->isNotEmpty()) {
                        $tracker->update([
                            'last_reminded_at' => now(),
                            'reminder_count' => $tracker->reminder_count + 1,
                        ]);
                        $stats['reminders']++;
                    }
                }

                $nextEscalation = $tracker->escalated_at
                    ? $tracker->escalated_at->copy()->addDays($repeatAfter)
                    : $tracker->entered_at->copy()->addDays($escalateAt);

                if (now()->greaterThanOrEqualTo($nextEscalation)) {
                    $recipients = $this->escalationRecipients($tracker->stage_slug);
                    $this->send($recipients, $policy, PolicyNotification::ESCALATION, [
                        'stage' => $tracker->stage_slug,
                        'days' => $days,
                    ]);

                    if ($recipients->isNotEmpty()) {
                        $tracker->update(['escalated_at' => now()]);
                        $stats['escalations']++;
                    }
                }
            });

        return $stats;
    }

    public function recipientsForStage(Policy $policy, string $stage): Collection
    {
        $recipients = match ($stage) {
            'sponsor_review' => $this->assignedSponsor($policy),
            'assurance_compliance_review' => $this->reviewers('assurance'),
            'management_review' => $this->reviewers('management'),
            default => collect(),
        };

        return $recipients
            ->reject(fn (User $user) => (int) $user->id === (int) $policy->owner_id)
            ->unique('id')
            ->values();
    }

    public function pendingApprovers(Policy $policy, string $stage): Collection
    {
        $version = $policy->currentVersion()->first();
        if (! $version) {
            return collect();
        }

        $actedIds = PolicyApproval::query()
            ->where('policy_version_id', $version->id)
            ->where('stage', self::APPROVAL_STAGES[$stage] ?? $stage)
            ->whereNotNull('approver_id')
            ->pluck('approver_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $this->recipientsForStage($policy, $stage)
            ->reject(fn (User $user) => in_array((int) $user->id, $actedIds, true))
            ->values();
    }

    private function assignedSponsor(Policy $policy): Collection
    {
        $sponsor = $policy->currentVersion()->first()?->sponsor;

        return $sponsor ? collect([$sponsor]) : collect();
    }

    private function reviewers(string $groupSlug): Collection
    {
        return User::query()
            ->whereHas('policyReviewerGroups', fn ($query) => $query->where('slug', $groupSlug))
            ->get();
    }

    private function escalationRecipients(string $stage): Collection
    {
        return match ($stage) {
            'sponsor_review' => $this->reviewers('assurance'),
            'assurance_compliance_review' => $this->reviewers('management'),
            'management_review' => User::query()
                ->whereHas('userRole', fn ($query) => $query
                    ->where('is_admin', true)
                    ->orWhereIn('name', ['admin', 'super-admin']))
                ->get(),
            default => collect(),
        };
    }

    private function closeOpenTrackers(Policy $policy): ?string
    {
        $trackers = PolicyStageTracker::open()
            ->where('policy_id', $policy->id)
            ->get();
        $previousStage = $trackers->last()?->stage_slug;

        $trackers->each->update(['resolved_at' => now()]);

        return $previousStage;
    }

    private function send(Collection $recipients, Policy $policy, string $type, array $context): void
    {
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new PolicyNotification($policy, $type, $context));
        }
    }
}
