<?php

namespace App\Notifications;

use App\Mail\PolicyWorkflowMail;
use App\Models\Policy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class PolicyWorkflowNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const REVIEW_REQUESTED   = 'review_requested';
    public const REVISION_REQUESTED = 'revision_requested';
    public const REJECTED           = 'rejected';
    public const APPROVED           = 'approved';
    public const PUBLISHED          = 'published';
    public const REMINDER           = 'reminder';
    public const ESCALATION         = 'escalation';

    public const STAGE_LABELS = [
        'sponsor_review'              => 'Sponsor',
        'assurance_compliance_review' => 'Assurance & Compliance',
        'management_review'           => 'Management Board',
    ];

    /**
     * @param array{stage?:string,actor?:?string,comment?:?string,days?:int} $context
     */
    public function __construct(
        public Policy $policy,
        public string $type,
        public array $context = [],
    ) {
        // Queue only after the workflow's DB transaction commits, so queued jobs never see half-saved data.
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): PolicyWorkflowMail
    {
        $c = $this->content();

        return (new PolicyWorkflowMail($c['heading'], [
            'recipientName' => $notifiable->name,
            'messageLines'  => [$c['message']],
            'comment'       => $this->context['comment'] ?? null,
            'policy'        => $this->policy,
            'actionUrl'     => $this->url(),
            'actionText'    => $c['action'],
        ]))->to($notifiable->email);
    }

    public function toDatabase(object $notifiable): array
    {
        $c = $this->content();

        return [
            'type'      => $this->type,
            'policy_id' => $this->policy->id,
            'title'     => $c['heading'],
            'message'   => $c['message'],
            'comment'   => $this->context['comment'] ?? null,
            'url'       => $this->url(),
        ];
    }

    private function url(): string
    {
        return rtrim(config('app.frontend_url'), '/')
            . config('policy_notifications.frontend_policy_path', '/policies')
            . '/' . $this->policy->uuid;
    }

    /** @return array{heading:string,message:string,action:string} */
    private function content(): array
    {
        $title = $this->policy->title;
        $stage = self::STAGE_LABELS[$this->context['stage'] ?? ''] ?? 'review';
        $actor = $this->context['actor'] ?? null;
        $days  = $this->context['days'] ?? 0;
        $by    = $actor ? " by {$actor}" : '';

        return match ($this->type) {
            self::REVIEW_REQUESTED => [
                'heading' => 'Policy Pending Your Review',
                'message' => "The policy \"{$title}\" has been sent for your review and approval.",
                'action'  => 'Review Policy',
            ],
            self::REVISION_REQUESTED => [
                'heading' => 'Revisions Requested on Your Policy',
                'message' => "Your policy \"{$title}\" has been reviewed{$by} and some changes need to be made before it can proceed.",
                'action'  => 'View Policy',
            ],
            self::REJECTED => [
                'heading' => 'Your Policy Was Rejected',
                'message' => "Your policy \"{$title}\" was rejected{$by}.",
                'action'  => 'View Policy',
            ],
            self::APPROVED => [
                'heading' => 'Your Policy Was Approved',
                'message' => "Your policy \"{$title}\" has completed the approval process and has been approved.",
                'action'  => 'View Policy',
            ],
            self::PUBLISHED => [
                'heading' => 'Your Policy Has Been Published',
                'message' => "Your policy \"{$title}\" has been published.",
                'action'  => 'View Policy',
            ],
            self::REMINDER => [
                'heading' => 'Reminder: Policy Awaiting Your Review',
                'message' => "The policy \"{$title}\" has been waiting for your review and approval for {$days} days.",
                'action'  => 'Review Policy',
            ],
            self::ESCALATION => [
                'heading' => 'Escalation: Policy Not Yet Reviewed',
                'message' => "The policy \"{$title}\" has been pending {$stage} review for {$days} days without action.",
                'action'  => 'View Policy',
            ],
        };
    }
}