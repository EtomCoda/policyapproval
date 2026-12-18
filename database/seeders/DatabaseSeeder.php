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
            PolicyTypeSeeder::class,
            DepartmentsTableSeeder::class,
            UserRoleSeeder::class,
            UserSeeder::class,
            SamplePolicySeeder::class,
        ]);
    }
}
