<?php

namespace Database\Seeders;

use App\Models\PolicyType;
use Illuminate\Database\Seeder;

class PolicyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Internal', 'slug' => 'internal', 'description' => 'Applies within the institution only.'],
            ['name' => 'External', 'slug' => 'external', 'description' => 'Applies to external stakeholders as well.'],
            ['name' => 'Regulatory', 'slug' => 'regulatory', 'description' => 'Required by an external regulator or law.'],
            ['name' => 'Procedural', 'slug' => 'procedural', 'description' => 'Defines step-by-step operating procedures.'],
        ];

        foreach ($types as $type) {
            PolicyType::updateOrCreate(
                ['slug' => $type['slug']],
                ['name' => $type['name'], 'description' => $type['description']]
            );
        }
    }
}
