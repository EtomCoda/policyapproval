<?php

namespace Database\Seeders;

use App\Models\PolicyReviewerGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PolicyReviewerGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'eligible-sponsors' => [
                'name' => 'Eligible Sponsors',
                'members' => [
                    'policy-demo-sponsor1@example.test',
                    'policy-demo-sponsor2@example.test',
                    'policy-demo-sponsor3@example.test',
                ],
            ],
            'assurance' => [
                'name' => 'Assurance Reviewers',
                'members' => [
                    'policy-demo-compliance@example.test',
                    'policy-demo-assurance-2@example.test',
                    'policy-demo-assurance-3@example.test',
                ],
            ],
            'management' => [
                'name' => 'Management Board',
                'members' => [
                    'policy-demo-executive@example.test',
                    'policy-demo-board-2@example.test',
                    'policy-demo-board-3@example.test',
                    'policy-demo-board-4@example.test',
                    'policy-demo-board-5@example.test',
                ],
            ],
        ];

        foreach ($groups as $slug => $attributes) {
            $group = PolicyReviewerGroup::updateOrCreate(
                ['slug' => $slug],
                ['name' => $attributes['name']]
            );

            foreach ($attributes['members'] as $email) {
                $member = User::where('email', $email)->first();
                if (!$member) {
                    throw new RuntimeException("Seed policy reviewer '{$email}' before reviewer groups.");
                }

                $group->members()->syncWithoutDetaching([$member->id]);
            }
        }
    }
}
