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
        Schema::table('users', function (Blueprint $table) {
            //
            // Add the department_id column
            $table->unsignedBigInteger('department_id')->nullable()->after('role'); // Adjust the position if needed

            // Add a foreign key constraint (if you have a departments table)
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            //
            // Drop the department_id column and the foreign key constraint
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');

        });
    }
};
