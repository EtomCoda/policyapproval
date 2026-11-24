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
            VendorCategorySeeder::class,
            VendorSeeder::class,
            DepartmentsTableSeeder::class,
            StatusesTableSeeder::class,
            UserSeeder::class,
            ResponseSeeder::class,
            TicketSeeder::class,
            CategorySeeder::class]);
    }
}
