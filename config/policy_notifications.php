<?php

return [
    // Remind the tier that currently holds the policy every N days.
    'reminder_interval_days' => env('POLICY_REMINDER_INTERVAL_DAYS', 7),

    // If still not actioned after N days, notify the next tier (admins for the Management Board stage).
    'escalation_after_days' => env('POLICY_ESCALATION_AFTER_DAYS', 30),

    // After the first escalation, escalate again every N days while the policy is still not actioned.
    'escalation_repeat_days' => env('POLICY_ESCALATION_REPEAT_DAYS', 14),

    // Share of eligible approvers who must approve before a policy moves to the next tier.
    'approval_threshold' => env('POLICY_APPROVAL_THRESHOLD', 0.75),

    // Link used in emails/in-app notifications. Final URL: {app.frontend_url}{path}/{policy uuid}
    'frontend_policy_path' => '/policies',
];