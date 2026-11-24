<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Create 5 top-level locations
        $topLocations = [];

        for ($i = 0; $i < 5; $i++) {
            $topLocations[] = Location::create([
                'parent_location_id' => null,
                'name' => $faker->city,
                'description' => $faker->optional()->sentence(),
                'status' => $faker->randomElement(['active', 'inactive']),
            ]);
        }

        // For each top-level location, create 3 child locations
        foreach ($topLocations as $parent) {
            for ($i = 0; $i < 3; $i++) {
                Location::create([
                    'parent_location_id' => $parent->id,
                    'name' => $faker->city,
                    'description' => $faker->optional()->sentence(),
                    'status' => $faker->randomElement(['active', 'inactive']),
                ]);
            }
        }
    }
}
