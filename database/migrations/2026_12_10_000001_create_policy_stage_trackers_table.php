<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_stage_trackers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->string('stage_slug');                       // sponsor_review | assurance_compliance_review | management_review
            $table->timestamp('entered_at');                    // when the policy landed in this stage
            $table->timestamp('last_reminded_at')->nullable();
            $table->unsignedInteger('reminder_count')->default(0);
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();       // set when the policy leaves the stage
            $table->timestamps();

            $table->index(['resolved_at', 'stage_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_stage_trackers');
    }
};