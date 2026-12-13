<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\PolicyReviewerGroup;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * TEST DATA ONLY: creates one policy owner, 5 sponsors, 3 assurance reviewers,
 * 3 management board members and an admin.
 * Password: POLICY_TEST_PASSWORD from .env (defaults to "Password123!" for local use).
 * Safe to re-run.
 *
 * Local:
 *   php artisan db:seed --class=PolicyTestUsersSeeder
 *
 * On a hosted TEST server (APP_ENV=production), it refuses to run unless
 * ALLOW_POLICY_TEST_SEED=true is set, and POLICY_TEST_PASSWORD should be a strong password.
 */
class PolicyTestUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') && ! env('ALLOW_POLICY_TEST_SEED')) {
            $this->command?->error('Refusing to seed test users in production. Set ALLOW_POLICY_TEST_SEED=true on a test-only server.');
            return;
        }

        $department = Department::firstOrCreate(['name' => 'Policy Test Department']);
        $otherDepartment = Department::firstOrCreate(['name' => 'Policy Test Governance']);

        $userRole = UserRole::firstOrCreate(['name' => 'user'], ['is_admin' => false]);
        $adminRole = UserRole::firstOrCreate(['name' => 'admin'], ['is_admin' => true]);

        $groups = [
            'sponsor' => PolicyReviewerGroup::firstOrCreate(['slug' => 'eligible-sponsors'], ['name' => 'Eligible Sponsors']),
            'assurance' => PolicyReviewerGroup::firstOrCreate(['slug' => 'assurance'], ['name' => 'Assurance Reviewers']),
            'management' => PolicyReviewerGroup::firstOrCreate(['slug' => 'management'], ['name' => 'Management Board']),
        ];

        $this->makeUser('Test Owner', 'owner@policytest.local', $userRole, $department);

        foreach (range(1, 5) as $i) {
            $this->makeUser("Test Sponsor {$i}", "sponsor{$i}@policytest.local", $userRole, $department, $groups['sponsor']);
        }

        foreach (range(1, 3) as $i) {
            $this->makeUser("Test Assurance {$i}", "assurance{$i}@policytest.local", $userRole, $otherDepartment, $groups['assurance']);
            $this->makeUser("Test Management {$i}", "management{$i}@policytest.local", $userRole, $otherDepartment, $groups['management']);
        }

        $this->makeUser('Test Admin', 'admin@policytest.local', $adminRole, $otherDepartment);

        $this->command?->info('Test users created. Password for all: ' . $this->password());
        $this->command?->info('Policy department id (use as department_id): ' . $department->id);
    }

    private function password(): string
    {
        return env('POLICY_TEST_PASSWORD', 'Password123!');
    }

    private function makeUser(string $name, string $email, UserRole $role, Department $department, ?PolicyReviewerGroup $group = null): void
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($this->password()),
                'user_role_id' => $role->id,
                'department_id' => $department->id,
            ]
        );

        // In case login requires a verified email
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($group) {
            $user->policyReviewerGroups()->syncWithoutDetaching([$group->id]);
        }
    }
}