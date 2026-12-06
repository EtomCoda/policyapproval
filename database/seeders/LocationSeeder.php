<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run()
    {
        for ($i = 1; $i <= 5; $i++) {
            $parent = Location::updateOrCreate(
                ['name' => "Sample Campus {$i}", 'parent_location_id' => 0],
                ['description' => 'Sample top-level location', 'status' => 'active']
            );

            for ($child = 1; $child <= 3; $child++) {
                Location::updateOrCreate(
                    ['name' => "Sample Building {$i}-{$child}", 'parent_location_id' => $parent->id],
                    ['description' => 'Sample child location', 'status' => 'active']
                );
            }
        }
    }
}
