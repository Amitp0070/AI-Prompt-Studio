<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lightweight tracking for Phase 4 AI-usage analytics. One row per AI
     * "refine" action. Intentionally minimal — no service layer, written
     * inline by the existing refine endpoint.
     */
    public function up(): void
    {
        Schema::create('ai_refinements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Nullable so a refinement survives if its source prompt is later deleted.
            $table->foreignId('prompt_id')->nullable()->constrained('prompts')->nullOnDelete();
            // Preset key (rewrite, professional, …) or "custom".
            $table->string('action')->default('custom');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_refinements');
    }
};
