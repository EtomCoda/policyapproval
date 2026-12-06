<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_version_id')->constrained('policy_versions')->cascadeOnDelete();
            $table->string('stage'); // sponsor, assurance_compliance, management
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision'); // pending, approved, rejected, revision_requested
            $table->text('comments')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['policy_version_id', 'stage', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_approvals');
    }
};
