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

    public const REVIEW_REQUESTED = 'review_requested';

    public const REVISION_REQUESTED = 'revision_requested';

    public const REJECTED = 'rejected';

    public const PUBLISHED = 'published';

    public const REMINDER = 'reminder';

    public const ESCALATION = 'escalation';

    private const STAGE_LABELS = [
        'sponsor_review' => 'Sponsor',
        'assurance_compliance_review' => 'Assurance & Compliance',
        'management_review' => 'Management Board',
    ];

    public function __construct(
        public Policy $policy,
        public string $type,
        public array $context = []
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): PolicyWorkflowMail
    {
        $content = $this->content();

        return (new PolicyWorkflowMail($content['heading'], [
            'recipientName' => $notifiable->name,
            'messageText' => $content['message'],
            'comment' => $this->context['comment'] ?? null,
            'policy' => $this->policy,
            'actionUrl' => $this->url(),
            'actionText' => $content['action'],
        ]))->to($notifiable->email);
    }

    public function toDatabase(object $notifiable): array
    {
        $content = $this->content();

        return [
            'type' => $this->type,
            'policy_id' => $this->policy->id,
            'policy_uuid' => $this->policy->uuid,
            'title' => $content['heading'],
            'message' => $content['message'],
            'comment' => $this->context['comment'] ?? null,
            'url' => $this->url(),
        ];
    }

    private function url(): string
    {
        return rtrim(config('app.frontend_url'), '/')
            .config('policy_notifications.frontend_policy_path', '/policies')
            .'/'.$this->policy->uuid;
    }

    private function content(): array
    {
        $title = $this->policy->title;
        $stage = self::STAGE_LABELS[$this->context['stage'] ?? ''] ?? 'review';
        $actor = $this->context['actor'] ?? null;
        $by = $actor ? " by {$actor}" : '';
        $days = $this->context['days'] ?? 0;

        return match ($this->type) {
            self::REVIEW_REQUESTED => [
                'heading' => 'Policy Pending Your Review',
                'message' => "The policy \"{$title}\" has been sent for your review and approval.",
                'action' => 'Review Policy',
            ],
            self::REVISION_REQUESTED => [
                'heading' => 'Revisions Requested on Your Policy',
                'message' => "Your policy \"{$title}\" has been reviewed{$by}; changes are needed before it can proceed.",
                'action' => 'View Policy',
            ],
            self::REJECTED => [
                'heading' => 'Your Policy Was Rejected',
                'message' => "Your policy \"{$title}\" was rejected{$by}.",
                'action' => 'View Policy',
            ],
            self::PUBLISHED => [
                'heading' => 'Your Policy Has Been Published',
                'message' => "Your policy \"{$title}\" has been published.",
                'action' => 'View Policy',
            ],
            self::REMINDER => [
                'heading' => 'Reminder: Policy Awaiting Your Review',
                'message' => "The policy \"{$title}\" has been waiting for your review for {$days} days.",
                'action' => 'Review Policy',
            ],
            self::ESCALATION => [
                'heading' => 'Escalation: Policy Not Yet Reviewed',
                'message' => "The policy \"{$title}\" has been pending {$stage} review for {$days} days without action.",
                'action' => 'View Policy',
            ],
        };
    }
}
