<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('policy_code')->nullable()->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('content')->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('policy_categories')->nullOnDelete();
            $table->foreignId('status_id')->constrained('policy_statuses')->restrictOnDelete();
            $table->date('effective_date')->nullable();
            $table->date('review_date')->nullable();
            $table->date('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status_id', 'review_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
