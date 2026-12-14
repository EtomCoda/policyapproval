<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $departmentId = Department::query()->value('id');
        $demoPassword = config('app.policy_demo_password');
        $hasDemoPassword = is_string($demoPassword) && $demoPassword !== '';

        $users = [
            [
                'name' => 'Policy Demo Owner',
                'email' => 'etomdanielex@gmail.com',
                'role' => 'user',
            ],
            [
                'name' => 'Policy Demo Sponsor1',
                'email' => 'policy-demo-sponsor1@example.test',
                'role' => 'eligible-sponsors',
            ],
            [
                'name' => 'Policy Demo Sponsor2',
                'email' => 'policy-demo-sponsor2@example.test',
                'role' => 'eligible-sponsors',
            ],
            [
                'name' => 'Policy Demo Sponsor3',
                'email' => 'policy-demo-sponsor3@example.test',
                'role' => 'eligible-sponsors',
            ],
            [
                'name' => 'Policy Demo Administrator',
                'email' => 'policy-demo-admin@example.test',
                'role' => 'admin',
            ],
            [
                'name' => 'Policy Demo Compliance Reviewer',
                'email' => 'policy-demo-compliance@example.test',
                'role' => 'assurance',
            ],
            [
                'name' => 'Policy Demo Management Member 1',
                'email' => 'policy-demo-executive@example.test',
                'role' => 'management',
            ],
            [
                'name' => 'Policy Demo Board Member 2',
                'email' => 'policy-demo-board-2@example.test',
                'role' => 'management',
            ],
            [
                'name' => 'Policy Demo Board Member 3',
                'email' => 'policy-demo-board-3@example.test',
                'role' => 'management',
            ],
            [
                'name' => 'Policy Demo Board Member 4',
                'email' => 'policy-demo-board-4@example.test',
                'role' => 'management',
            ],
            [
                'name' => 'Policy Demo Board Member 5',
                'email' => 'policy-demo-board-5@example.test',
                'role' => 'management',
            ],
            [
                'name' => 'Policy Demo Assurance Reviewer 2',
                'email' => 'policy-demo-assurance-2@example.test',
                'role' => 'assurance',
            ],
            [
                'name' => 'Policy Demo Assurance Reviewer 3',
                'email' => 'policy-demo-assurance-3@example.test',
                'role' => 'assurance',
            ],
        ];

        foreach ($users as $attributes) {
            $roleId = UserRole::where('name', $attributes['role'])->value('id');

            if (!$roleId) {
                throw new \RuntimeException("The '{$attributes['role']}' user role must be seeded before users.");
            }

            $user = User::firstOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => $hasDemoPassword
                        ? Hash::make($demoPassword)
                        : Hash::make(Str::random(40)),
                    'user_role_id' => $roleId,
                    'department_id' => $departmentId,
                ]
            );

            $changes = [];

            if ((int) $user->user_role_id !== (int) $roleId) {
                $changes['user_role_id'] = $roleId;
            }

            if ($hasDemoPassword && ! $user->wasRecentlyCreated) {
                $changes['password'] = Hash::make($demoPassword);
            }

            if ($changes) {
                $user->forceFill($changes)->save();
            }
        }
    }
}
