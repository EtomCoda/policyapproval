<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('docroom_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('requester_name');
            $table->string('requester_email');
            $table->string('programme_title')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->string('department_other')->nullable();
            $table->text('purpose');
            $table->json('job_types');
            $table->unsignedInteger('total_pages');
            $table->unsignedInteger('total_copies');
            $table->string('paper_type');
            $table->json('paper_output');
            $table->text('remark')->nullable();
            $table->string('pickup_preference');
            $table->boolean('consent')->default(false);
            $table->foreignId('status_id')->nullable()->constrained('docroom_statuses')->onDelete('set null');
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('reference')->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('docroom_requests');
    }
};
