<?php

namespace App\Console\Commands;

use App\Services\PolicyNotificationService;
use Illuminate\Console\Command;

class SendPolicyReminders extends Command
{
    protected $signature = 'policies:send-reminders';

    protected $description = 'Send reminders and escalations for policies awaiting review';

    public function handle(PolicyNotificationService $service): int
    {
        $stats = $service->processReminders();
        $this->info("Reminders sent: {$stats['reminders']}, escalations sent: {$stats['escalations']}");

        return self::SUCCESS;
    }
}
