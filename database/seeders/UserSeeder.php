<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Department;
use Faker\Factory as Faker;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        $faker = Faker::create();
        // Retrieve all department IDs from the departments table
        $departments = Department::all();

        foreach (range(1, 5) as $index) {
            // Randomly assign a role: admin, super-admin, support1, support2, support3, or user
            $role = $faker->randomElement(['admin', 'super-admin', 'support1', 'support2', 'support3', 'user']);

            // Assign department_id only if the role is admin, super-admin, or support*
            if (in_array($role, ['admin', 'support1', 'support2', 'support3'])) {
                $departmentId = $departments->isNotEmpty() ? $departments->random()->id : null;
            } else {
                $departmentId = null;  // If the role is not admin/support, department_id will be null
            }

            User::create([
                'name' => $faker->name,
                'email' => $faker->unique()->safeEmail,
                'password' => Hash::make(Str::random(16)), // Random password
                'department_id' => $departmentId,
                'role' => $role,
            ]);
        }

        /* // Create a sample user
        User::create([
           'name' => 'John Doe',
           'email' => 'john@example.com',
           'password' => Hash::make('password123')
       ]); */
    }
}
