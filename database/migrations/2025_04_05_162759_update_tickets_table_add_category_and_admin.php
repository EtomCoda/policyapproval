<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        //
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable();
            $table->json('sub_categories')->nullable();
            $table->unsignedBigInteger('assigned_admin_id')->nullable();
            $table->unsignedBigInteger('priority_id')->nullable();
            $table->string('title');

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('set null');
            $table->foreign('assigned_admin_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('priority_id')->references('id')->on('priorities')->onDelete('set null');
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
