<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
     public function run()
    {
        /*Faq::create([
            'category_id' => 1,
            'question' => 'How do I reset my password?',
            'response' => 'Click on "Forgot password" at the login screen.',
            'created_by' => 1, // example user
        ]);*/

        $categories = Category::where('parent_category_id', '>', 0)->pluck('id')->toArray();

        if (empty($categories)) {
            $this->command->warn('No subcategories found. Seeder aborted.');
            return;
        }

        $userId = User::query()->value('id');
        if ($userId === null) {
            $this->command->warn('No users found. Seeder aborted.');
            return;
        }

        for ($i = 0; $i < 20; $i++) {
            Faq::create([
                'category_id' => fake()->randomElement($categories),
                'question' => fake()->sentence(6, true) . '?',
                'response' => fake()->paragraph(2, true),
                'created_by' => $userId,
            ]);
        }
    }
}
