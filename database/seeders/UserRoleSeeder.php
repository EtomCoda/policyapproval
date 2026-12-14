<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;

class UserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * The policy review stages are user roles now, so every role the workflow
     * checks for is seeded here.
     *
     * @return void
     */
    public function run()
    {
        $roles = [
            'super-admin' => true,
            'admin' => true,
            'user' => false,
            'assurance' => false,
            'eligible-sponsors' => false,
            'management' => false,
        ];

        foreach ($roles as $role => $isAdmin) {
            UserRole::firstOrCreate(
                ['name' => $role],
                ['is_admin' => $isAdmin]
            );
        }

        // Drop roles that the policy system no longer uses.
        UserRole::whereIn('name', ['executive', 'support1', 'support2', 'docroom-staff', 'compliance'])
            ->whereDoesntHave('users')
            ->delete();
    }
}
