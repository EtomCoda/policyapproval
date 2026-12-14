<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The final role list. Policy reviewer stages are roles now, so the
     * policy_reviewer_groups tables are no longer needed.
     */
    private const ROLES = [
        'user' => false,
        'admin' => true,
        'super-admin' => true,
        'assurance' => false,
        'eligible-sponsors' => false,
        'management' => false,
    ];

    private const RETIRED_ROLES = ['executive', 'support1', 'support2', 'docroom-staff', 'compliance'];

    private const REVIEWER_SLUGS = ['assurance', 'eligible-sponsors', 'management'];

    public function up(): void
    {
        $now = now();

        foreach (self::ROLES as $name => $isAdmin) {
            if (!DB::table('user_roles')->where('name', $name)->exists()) {
                DB::table('user_roles')->insert([
                    'name' => $name,
                    'is_admin' => $isAdmin,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $roleId = fn (string $name) => DB::table('user_roles')->where('name', $name)->value('id');

        // Move each policy reviewer group member onto the matching role.
        if (Schema::hasTable('policy_reviewer_groups') && Schema::hasTable('policy_reviewer_group_user')) {
            $adminRoleIds = DB::table('user_roles')
                ->whereIn('name', ['admin', 'super-admin'])
                ->pluck('id');

            foreach (DB::table('policy_reviewer_groups')->get() as $group) {
                $targetRoleId = $roleId($group->slug);

                if (!$targetRoleId) {
                    continue;
                }

                $memberIds = DB::table('policy_reviewer_group_user')
                    ->where('policy_reviewer_group_id', $group->id)
                    ->pluck('user_id');

                if ($memberIds->isEmpty()) {
                    continue;
                }

                // Administrators keep their admin role.
                DB::table('users')
                    ->whereIn('id', $memberIds)
                    ->whereNotIn('user_role_id', $adminRoleIds)
                    ->update(['user_role_id' => $targetRoleId, 'updated_at' => $now]);
            }
        }

        // No user keeps a retired role.
        $retiredRoleIds = DB::table('user_roles')
            ->whereIn('name', self::RETIRED_ROLES)
            ->pluck('id');

        if ($retiredRoleIds->isNotEmpty()) {
            DB::table('users')
                ->whereIn('user_role_id', $retiredRoleIds)
                ->update(['user_role_id' => $roleId('user'), 'updated_at' => $now]);
            DB::table('user_roles')->whereIn('id', $retiredRoleIds)->delete();
        }

        Schema::dropIfExists('policy_reviewer_group_user');
        Schema::dropIfExists('policy_reviewer_groups');
    }

    public function down(): void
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
                $table->unique(['policy_reviewer_group_id', 'user_id'], 'policy_reviewer_group_user_unique');
            });
        }

        $now = now();

        foreach (self::REVIEWER_SLUGS as $slug) {
            $groupId = DB::table('policy_reviewer_groups')->where('slug', $slug)->value('id');

            if (!$groupId) {
                $groupId = DB::table('policy_reviewer_groups')->insertGetId([
                    'name' => str($slug)->headline()->toString(),
                    'slug' => $slug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $userIds = DB::table('users')
                ->where('user_role_id', DB::table('user_roles')->where('name', $slug)->value('id'))
                ->pluck('id');

            foreach ($userIds as $userId) {
                DB::table('policy_reviewer_group_user')->insertOrIgnore([
                    'policy_reviewer_group_id' => $groupId,
                    'user_id' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
