<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $requester = User::where('email', 'etomdanielex@gmail.com')->firstOrFail();
        $assignedAdmin = User::whereIn(
            'user_role_id',
            UserRole::whereIn('name', ['admin', 'support1', 'support2'])->select('id')
        )->first();
        $department = Department::query()->first();
        $category = Category::query()->first();
        $priority = Priority::query()->first();
        $status = Status::query()->first();

        if (!$assignedAdmin || !$department || !$category || !$priority || !$status) {
            throw new \RuntimeException(
                'Ticket seed data requires an admin/support user, department, category, priority, and status.'
            );
        }

        foreach (range(1, 20) as $index) {
            Ticket::firstOrCreate(
                ['title' => sprintf('Database seed ticket %02d', $index)],
                [
                    'user_id' => $requester->id,
                    'content' => 'Sample ticket content for local development.',
                    'department_id' => $department->id,
                    'status_id' => $status->id,
                    'category_id' => $category->id,
                    'sub_categories' => [],
                    'assigned_admin_id' => $assignedAdmin->id,
                    'priority_id' => $priority->id,
                    'files' => null,
                ]
            );
        }
    }
}
