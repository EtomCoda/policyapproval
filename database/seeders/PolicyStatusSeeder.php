<?php

namespace Database\Seeders;

use App\Models\PolicyStatus;
use Illuminate\Database\Seeder;

class PolicyStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Draft', 'slug' => 'draft'],
            ['name' => 'Submitted', 'slug' => 'submitted'],
            ['name' => 'Sponsor Review', 'slug' => 'sponsor_review'],
            ['name' => 'Assurance and Compliance Review', 'slug' => 'assurance_compliance_review'],
            ['name' => 'Management Review', 'slug' => 'management_review'],
            ['name' => 'Revision Requested', 'slug' => 'revision_requested'],
            ['name' => 'Approved', 'slug' => 'approved'],
            ['name' => 'Rejected', 'slug' => 'rejected'],
            ['name' => 'Published', 'slug' => 'published'],
            ['name' => 'Review Due', 'slug' => 'review_due'],
            ['name' => 'Archived', 'slug' => 'archived'],
        ];

        foreach ($statuses as $status) {
            PolicyStatus::updateOrCreate(
                ['slug' => $status['slug']],
                ['name' => $status['name']]
            );
        }
    }
}
