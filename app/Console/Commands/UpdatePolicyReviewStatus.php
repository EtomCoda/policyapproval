<?php

namespace App\Console\Commands;

use App\Models\Policy;
use App\Models\PolicyAuditEvent;
use App\Models\PolicyStatus;
use Illuminate\Console\Command;

class UpdatePolicyReviewStatus extends Command
{
    protected $signature = 'policies:update-review-status';
    protected $description = 'Mark published policies due for review within 30 days.';

    public function handle(): int
    {
        $publishedStatus = PolicyStatus::where('slug', 'published')->first();
        $reviewDueStatus = PolicyStatus::where('slug', 'review_due')->first();

        if (!$publishedStatus || !$reviewDueStatus) {
            $this->warn('Policy statuses have not been seeded.');
            return self::FAILURE;
        }

        $count = 0;

        Policy::with('status')
            ->where('status_id', $publishedStatus->id)
            ->whereNotNull('review_date')
            ->whereDate('review_date', '<=', now()->addDays(30)->toDateString())
            ->get()
            ->each(function (Policy $policy) use ($reviewDueStatus, &$count) {
                $fromStatus = $policy->status?->slug;
                $policy->update(['status_id' => $reviewDueStatus->id]);

                PolicyAuditEvent::create([
                    'policy_id' => $policy->id,
                    'actor_id' => null,
                    'event' => 'review_due',
                    'from_status' => $fromStatus,
                    'to_status' => 'review_due',
                    'metadata' => ['review_date' => $policy->review_date?->toDateString()],
                ]);

                $count++;
            });

        $this->info("Marked {$count} policies due for review.");
        return self::SUCCESS;
    }
}
