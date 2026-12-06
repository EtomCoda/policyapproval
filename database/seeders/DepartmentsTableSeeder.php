<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DepartmentsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Example seed data
        $departments = [
            ['name' => 'Finance', 'hod_id' => [1, 2]],
            ['name' => 'Human Resources', 'hod_id' => [3]],
            ['name' => 'IT', 'hod_id' => [4, 5, 6]],
            ['name' => 'Marketing', 'hod_id' => []], // No HODs assigned
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['name' => $department['name']],
                ['hod_id' => $department['hod_id']]
            );
        }
    }
}
