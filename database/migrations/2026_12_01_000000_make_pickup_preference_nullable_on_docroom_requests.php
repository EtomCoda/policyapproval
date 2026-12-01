<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('ALTER TABLE docroom_requests RENAME COLUMN pickup_preference TO pickup_preference_old');
            DB::statement('ALTER TABLE docroom_requests ADD COLUMN pickup_preference VARCHAR(255) NULL');
            DB::statement('UPDATE docroom_requests SET pickup_preference = pickup_preference_old');
            DB::statement('ALTER TABLE docroom_requests DROP COLUMN pickup_preference_old');
        } else {
            DB::statement('ALTER TABLE docroom_requests MODIFY pickup_preference VARCHAR(255) NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement("UPDATE docroom_requests SET pickup_preference = '' WHERE pickup_preference IS NULL");
            DB::statement('ALTER TABLE docroom_requests RENAME COLUMN pickup_preference TO pickup_preference_old');
            DB::statement('ALTER TABLE docroom_requests ADD COLUMN pickup_preference VARCHAR(255) NOT NULL DEFAULT ""');
            DB::statement('UPDATE docroom_requests SET pickup_preference = pickup_preference_old');
            DB::statement('ALTER TABLE docroom_requests DROP COLUMN pickup_preference_old');
        } else {
            DB::statement("ALTER TABLE docroom_requests MODIFY pickup_preference VARCHAR(255) NOT NULL DEFAULT ''");
        }
    }
};
