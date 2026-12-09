<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('policy_reviewer_groups')->insertOrIgnore([
            [
                'name' => 'Eligible Sponsors',
                'slug' => 'eligible-sponsors',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        if (!Schema::hasColumn('policy_versions', 'sponsor_id')) {
            Schema::table('policy_versions', function (Blueprint $table) {
                $table->foreignId('sponsor_id')
                    ->nullable()
                    ->after('submitted_by')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        $existingSponsorDecisions = DB::table('policy_approvals')
            ->where('stage', 'sponsor')
            ->whereNotNull('approver_id')
            ->orderBy('decided_at')
            ->get(['policy_version_id', 'approver_id']);

        foreach ($existingSponsorDecisions as $decision) {
            DB::table('policy_versions')
                ->where('id', $decision->policy_version_id)
                ->whereNull('sponsor_id')
                ->update(['sponsor_id' => $decision->approver_id]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('policy_versions', 'sponsor_id')) {
            Schema::table('policy_versions', function (Blueprint $table) {
                $table->dropForeign(['sponsor_id']);
                $table->dropColumn('sponsor_id');
            });
        }
    }
};
