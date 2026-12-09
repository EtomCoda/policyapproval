<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            PolicyStatusSeeder::class,
            PolicyCategorySeeder::class,
            DepartmentsTableSeeder::class,
            StatusesTableSeeder::class,
            UserRoleSeeder::class,
            PrioritySeeder::class,
            UserSeeder::class,
            PolicyReviewerGroupSeeder::class,
            CategorySeeder::class,
            LocationSeeder::class,
            FaqSeeder::class,
            TicketSeeder::class,
            ResponseSeeder::class,
            SamplePolicySeeder::class,
        ]);
    }
}
