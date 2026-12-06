<?php

namespace Database\Seeders;

use App\Models\Priority;
use Illuminate\Database\Seeder;

class PrioritySeeder extends Seeder
{
    public function run(): void
    {
        $priorities = [
            ['name' => 'Low', 'max_response_time' => 1440],
            ['name' => 'Medium', 'max_response_time' => 480],
            ['name' => 'High', 'max_response_time' => 120],
            ['name' => 'Urgent', 'max_response_time' => 30],
        ];

        foreach ($priorities as $priority) {
            Priority::updateOrCreate(
                ['name' => $priority['name']],
                ['max_response_time' => $priority['max_response_time']]
            );
        }
    }
}
