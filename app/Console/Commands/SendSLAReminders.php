<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketSLAWarningMail;
use App\Http\Controllers\TicketController;
use App\Models\User;
use App\Models\Ticket;
use App\Models\Status;
use App\Models\Priority;

class SendSLAReminders extends Command
{
    protected $signature = 'tickets:send-sla-reminders';
    protected $description = 'Send SLA reminder and breach notifications to relevant admins.';

    public function handle()
    {
        $controller = new TicketController();
        $dueTickets = json_decode(json_encode($controller->monitorSLA()), true);

        if (empty($dueTickets)) {
            $this->info('No tickets found for SLA processing.');
            return;
        }

        // Nearing breach
        foreach ($dueTickets['nearing_breach'] ?? [] as $item) {
            $this->processTicketNotification($item, 'nearing');
        }

        // Breached
        foreach ($dueTickets['breached'] ?? [] as $item) {
            $this->processTicketNotification($item, 'breached');
        }

        $this->info('✅ All SLA reminders processed successfully.');
    }

    /**
     * Process each SLA notification.
     */
    protected function processTicketNotification(array $ticketItem, string $type): void
    {
        $ticketData = $ticketItem['ticket'] ?? [];

        // Build Eloquent model with relations
        $ticketModel = $this->hydrateTicketModel($ticketData);

        // Recipient
        $adminEmail = $this->resolveRecipientEmail($ticketData, $type);

        // Extract readable fields
        $priorityName = $ticketModel->priority->name ?? 'N/A';
        $statusName   = $ticketModel->status->name ?? 'N/A';

        /*$this->info(sprintf(
            "%s Ticket → ID: %s | Admin: %s | Priority: %s | Status: %s | Max: %s | Elapsed: %s | %%Elapsed: %s",
            ucfirst($type),
            $ticketModel->id ?? 'N/A',
            $adminEmail,
            $priorityName,
            $statusName,
            $ticketItem['maxmin'] ?? 'N/A',
            $ticketItem['elapsedmin'] ?? 'N/A',
            $ticketItem['percentage_elapsed'] ?? 'N/A'
        ));*/

        // Send email
        try {
            Mail::to($adminEmail)->send(new TicketSLAWarningMail($ticketModel));
        } catch (\Throwable $e) {
            Log::error("❌ Failed to send {$type} SLA email", [
                'ticket_id' => $ticketModel->id ?? null,
                'email' => $adminEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Hydrate Ticket model with related models.
     */
    protected function hydrateTicketModel(array $data): Ticket
    {
        // Create base ticket model
        $ticket = (new Ticket)->forceFill([
            'id' => $data['id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'content' => $data['content'] ?? null,
            'title' => $data['title'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'status_id' => $data['status_id'] ?? null,
            'priority_id' => $data['priority_id'] ?? null,
            'assigned_admin_id' => $data['assigned_admin_id'] ?? null,
            'created_at' => $data['created_at'] ?? null,
            'updated_at' => $data['updated_at'] ?? null,
        ]);

        // Attach relations safely
        if (!empty($data['priority'])) {
            $priority = new Priority($data['priority']);
            $ticket->setRelation('priority', $priority);
        }

        if (!empty($data['status'])) {
            $status = new Status($data['status']);
            $ticket->setRelation('status', $status);
        }

        if (!empty($data['assigned_admin'])) {
            $admin = new User($data['assigned_admin']);
            $ticket->setRelation('assignedAdmin', $admin);
        }

        return $ticket;
    }

    /**
     * Determine email recipient.
     */
    protected function resolveRecipientEmail(array $ticketData, string $type): string
    {
        if ($type === 'nearing') {
            return $ticketData['assigned_admin']['email'] ?? 'N/A';
        }

        // For breached tickets
        $departmentId = $ticketData['department_id'] ?? null;

        $user = User::whereHas('userRole', fn($q) => $q->where('name', 'support2'))
            ->where('department_id', $departmentId)
            ->first();

        if (!$user) {
            $user = User::whereHas('userRole', fn($q) =>
                $q->where('name', 'admin')->orWhere('is_admin', true)
            )
            ->where('department_id', $departmentId)
            ->first();
        }

        return $user->email ?? 'N/A';
    }
}
