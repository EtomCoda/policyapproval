<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Copy existing users.category_id values into pivot table.
        $rows = DB::table('users')
            ->whereNotNull('category_id')
            ->get(['id', 'category_id']);

        $now = now();
        foreach ($rows as $row) {
            DB::table('category_user')->insertOrIgnore([
                'category_id' => $row->category_id,
                'user_id' => $row->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasColumn('users', 'category_id')) {
            $fkExists = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'users'
                   AND COLUMN_NAME = 'category_id'
                   AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1"
            );

            if ($fkExists) {
                Schema::table('users', function (Blueprint $table) use ($fkExists) {
                    $table->dropForeign($fkExists->CONSTRAINT_NAME);
                });
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('category_id');
            });
        }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
        });

        // Restore one category per user (first pivot row wins).
        $pivot = DB::table('category_user')
            ->orderBy('id')
            ->get(['category_id', 'user_id']);

        $seen = [];
        foreach ($pivot as $row) {
            if (isset($seen[$row->user_id])) {
                continue;
            }
            $seen[$row->user_id] = true;
            DB::table('users')->where('id', $row->user_id)->update([
                'category_id' => $row->category_id,
            ]);
        }
    }
};
