<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('policy_reviewer_groups')) {
            Schema::create('policy_reviewer_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('policy_reviewer_group_user')) {
            Schema::create('policy_reviewer_group_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('policy_reviewer_group_id')
                    ->constrained('policy_reviewer_groups')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(
                    ['policy_reviewer_group_id', 'user_id'],
                    'policy_reviewer_group_user_unique'
                );
            });
        } elseif (!collect(DB::select('SHOW INDEX FROM policy_reviewer_group_user'))
            ->contains(fn ($index) => $index->Key_name === 'policy_reviewer_group_user_unique')) {
            Schema::table('policy_reviewer_group_user', function (Blueprint $table) {
                $table->unique(
                    ['policy_reviewer_group_id', 'user_id'],
                    'policy_reviewer_group_user_unique'
                );
            });
        }

        $now = now();
        DB::table('policy_reviewer_groups')->insertOrIgnore([
            ['name' => 'Assurance Reviewers', 'slug' => 'assurance', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Management Board', 'slug' => 'management', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $complianceRoleId = DB::table('user_roles')->where('name', 'compliance')->value('id');
        if ($complianceRoleId) {
            $userRoleId = DB::table('user_roles')->where('name', 'user')->value('id');
            if (!$userRoleId) {
                $userRoleId = DB::table('user_roles')->insertGetId([
                    'name' => 'user',
                    'is_admin' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $assuranceGroupId = DB::table('policy_reviewer_groups')
                ->where('slug', 'assurance')
                ->value('id');
            $complianceUsers = DB::table('users')
                ->where('user_role_id', $complianceRoleId)
                ->pluck('id');

            foreach ($complianceUsers as $userId) {
                DB::table('policy_reviewer_group_user')->insert([
                    'policy_reviewer_group_id' => $assuranceGroupId,
                    'user_id' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('users')
                ->where('user_role_id', $complianceRoleId)
                ->update(['user_role_id' => $userRoleId, 'updated_at' => $now]);
            DB::table('user_roles')->where('id', $complianceRoleId)->delete();
        }
    }

    public function down(): void
    {
        $complianceRoleId = DB::table('user_roles')->where('name', 'compliance')->value('id');
        if (!$complianceRoleId) {
            $now = now();
            $complianceRoleId = DB::table('user_roles')->insertGetId([
                'name' => 'compliance',
                'is_admin' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $assuranceGroupId = DB::table('policy_reviewer_groups')
            ->where('slug', 'assurance')
            ->value('id');
        if ($assuranceGroupId) {
            $assuranceMemberIds = DB::table('policy_reviewer_group_user')
                ->where('policy_reviewer_group_id', $assuranceGroupId)
                ->pluck('user_id');
            DB::table('users')
                ->whereIn('id', $assuranceMemberIds)
                ->update(['user_role_id' => $complianceRoleId, 'updated_at' => now()]);
        }

        Schema::dropIfExists('policy_reviewer_group_user');
        Schema::dropIfExists('policy_reviewer_groups');
    }
};
