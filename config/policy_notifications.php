<?php

return [
    'reminder_interval_days' => env('POLICY_REMINDER_INTERVAL_DAYS', 7),
    'escalation_after_days' => env('POLICY_ESCALATION_AFTER_DAYS', 30),
    'escalation_repeat_days' => env('POLICY_ESCALATION_REPEAT_DAYS', 14),
    'frontend_policy_path' => '/policies',
];
