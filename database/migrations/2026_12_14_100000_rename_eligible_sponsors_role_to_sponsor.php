<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The first review stage is called "sponsor" now. The code checks for that
     * name, so the role row must use it too.
     */
    public function up(): void
    {
        $oldRoleId = DB::table('user_roles')->where('name', 'eligible-sponsors')->value('id');

        if (!$oldRoleId) {
            return;
        }

        $newRoleId = DB::table('user_roles')->where('name', 'sponsor')->value('id');

        // Both rows can exist if someone seeded the new role name first.
        // Move the users to the "sponsor" row and drop the old one.
        if ($newRoleId) {
            DB::table('users')
                ->where('user_role_id', $oldRoleId)
                ->update(['user_role_id' => $newRoleId]);

            DB::table('user_roles')->where('id', $oldRoleId)->delete();

            return;
        }

        DB::table('user_roles')
            ->where('id', $oldRoleId)
            ->update([
                'name' => 'sponsor',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (DB::table('user_roles')->where('name', 'eligible-sponsors')->exists()) {
            return;
        }

        DB::table('user_roles')
            ->where('name', 'sponsor')
            ->update([
                'name' => 'eligible-sponsors',
                'updated_at' => now(),
            ]);
    }
};
