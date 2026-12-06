<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\UserRole;

class UserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */public function run()
    {
        $roles = ['super-admin', 'admin', 'executive', 'support1', 'support2', 'compliance', 'docroom-staff', 'user'];

        foreach ($roles as $role) {
            UserRole::firstOrCreate(
                ['name' => $role],
                ['is_admin' => in_array($role, ['super-admin', 'admin', 'executive', 'support1', 'support2', 'docroom-staff']) ? true : false]
            );
        }
    }
}
