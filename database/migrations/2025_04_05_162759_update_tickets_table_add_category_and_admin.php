<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable();
            }
            if (!Schema::hasColumn('tickets', 'sub_categories')) {
                $table->json('sub_categories')->nullable();
            }
            if (!Schema::hasColumn('tickets', 'assigned_admin_id')) {
                $table->unsignedBigInteger('assigned_admin_id')->nullable();
            }
            if (!Schema::hasColumn('tickets', 'priority_id')) {
                $table->unsignedBigInteger('priority_id')->nullable();
            }
            if (!Schema::hasColumn('tickets', 'title')) {
                $table->string('title');
            }
        });

        $constraintNames = collect(DB::select(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets'"
        ))->pluck('CONSTRAINT_NAME')->all();

        Schema::table('tickets', function (Blueprint $table) use ($constraintNames) {
            if (!in_array('tickets_category_id_foreign', $constraintNames, true)) {
                $table->foreign('category_id')->references('id')->on('categories')->onDelete('set null');
            }
            if (!in_array('tickets_assigned_admin_id_foreign', $constraintNames, true)) {
                $table->foreign('assigned_admin_id')->references('id')->on('users')->onDelete('set null');
            }
            if (!in_array('tickets_priority_id_foreign', $constraintNames, true)) {
                $table->foreign('priority_id')->references('id')->on('priorities')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['assigned_admin_id']);
            $table->dropForeign(['priority_id']);
            $table->dropColumn(['category_id', 'sub_categories', 'assigned_admin_id', 'priority_id', 'title']);
        });
    }
};
