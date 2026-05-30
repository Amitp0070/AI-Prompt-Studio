<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5 performance: index the columns the Content Library status
 * derivation and the analytics aggregates filter / group by. Foreign keys
 * (user_id, prompt_id) are already indexed by their constraints.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_logs', function (Blueprint $table) {
            $table->index('status');
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->index('is_active');
        });
        Schema::table('ai_refinements', function (Blueprint $table) {
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::table('post_logs', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
        });
        Schema::table('ai_refinements', function (Blueprint $table) {
            $table->dropIndex(['action']);
        });
    }
};
