<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Response;
use App\Models\Request as UserRequest;
use Faker\Factory as Faker;

class ResponseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Create 30 fake responses associated with requests
        foreach (range(1, 30) as $index) {
            Response::create([
                'request_id' => UserRequest::inRandomOrder()->first()->id, // Random request
                'content' => $faker->paragraph,
                'files' => $faker->optional()->url, // Random URL or null
            ]);
        }
    }
}
