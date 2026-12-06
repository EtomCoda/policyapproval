<?php

namespace Database\Seeders;

use App\Models\PolicyCategory;
use Illuminate\Database\Seeder;

class PolicyCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Governance and Administration', 'slug' => 'governance-administration'],
            ['name' => 'People and Culture', 'slug' => 'people-culture'],
            ['name' => 'Finance and Procurement', 'slug' => 'finance-procurement'],
            ['name' => 'Information Technology', 'slug' => 'information-technology'],
            ['name' => 'Academic and Research', 'slug' => 'academic-research'],
            ['name' => 'Health, Safety and Facilities', 'slug' => 'health-safety-facilities'],
        ];

        foreach ($categories as $category) {
            PolicyCategory::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'parent_id' => null]
            );
        }

        $subcategories = [
            ['name' => 'Records Management', 'slug' => 'records-management', 'parent' => 'governance-administration'],
            ['name' => 'Code of Conduct', 'slug' => 'code-of-conduct', 'parent' => 'people-culture'],
            ['name' => 'Procurement', 'slug' => 'procurement', 'parent' => 'finance-procurement'],
            ['name' => 'Data Protection and Privacy', 'slug' => 'data-protection-privacy', 'parent' => 'information-technology'],
            ['name' => 'Information Security', 'slug' => 'information-security', 'parent' => 'information-technology'],
            ['name' => 'Research Ethics', 'slug' => 'research-ethics', 'parent' => 'academic-research'],
            ['name' => 'Workplace Safety', 'slug' => 'workplace-safety', 'parent' => 'health-safety-facilities'],
        ];

        foreach ($subcategories as $category) {
            $parentId = PolicyCategory::where('slug', $category['parent'])->value('id');

            if (!$parentId) {
                throw new \RuntimeException("Missing parent policy category '{$category['parent']}'.");
            }

            PolicyCategory::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'parent_id' => $parentId]
            );
        }
    }
}
