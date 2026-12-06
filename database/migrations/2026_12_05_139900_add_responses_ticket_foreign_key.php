<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('responses') && Schema::hasTable('tickets')) {
            Schema::table('responses', function (Blueprint $table) {
                $table->foreign('ticket_id')
                    ->references('id')
                    ->on('tickets')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('responses')) {
            Schema::table('responses', function (Blueprint $table) {
                $table->dropForeign(['ticket_id']);
            });
        }
    }
};
