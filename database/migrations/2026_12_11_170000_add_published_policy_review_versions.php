<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policy_versions', function (Blueprint $table) {
            $table->text('summary')->nullable()->after('title');
            $table->string('review_type')->nullable()->after('change_summary');
            $table->foreignId('based_on_version_id')
                ->nullable()
                ->after('review_type')
                ->constrained('policy_versions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('policy_versions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('based_on_version_id');
            $table->dropColumn(['summary', 'review_type']);
        });
    }
};
