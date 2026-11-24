<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        // Ensure there are users in the system to assign as 'created_by'
        $userIds = User::pluck('id')->toArray();

        if (empty($userIds)) {
            $this->command->warn('No users found. Please seed the users table first.');
            return;
        }

        // Create 15 random categories
        Category::factory(15)->create([
            'department_id' => rand(1, 4), // Assign a random department ID (1-4)
            'created_by' => $userIds[array_rand($userIds)], // Assign a random user as creator
        ]);
    }
}
