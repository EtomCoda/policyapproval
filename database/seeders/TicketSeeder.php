<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\Department;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Create 20 fake requests associated with users
        foreach (range(1, 20) as $index) {
            Ticket::create([
                'user_id' => User::inRandomOrder()->first()->id, // Random user
                'title' => $faker->sentence, // Random title
                'priority_id' => $faker->numberBetween(1, 5), // Random priority
                'category_id' => $faker->numberBetween(1, 5), // Random category
                'sub_categories' => json_encode(Category::inRandomOrder()->limit(3)->pluck('id')->toArray()), // Random sub-categories
                'assigned_admin_id' => User::where('role', 'admin')->inRandomOrder()->first()->id, // Random admin
                'department_id' => Department::inRandomOrder()->first()->id, // Random department
                'status_id' => Status::inRandomOrder()->first()->id, // Random status
                'content' => $faker->sentence,
                'files' => $faker->optional()->url, // Random URL or null
            ]);
        }
    }
}
