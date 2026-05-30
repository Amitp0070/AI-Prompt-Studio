<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the prompt_id foreign key that the Schedule Eloquent
     * model has always referenced but that the original
     * create_schedules_table migration omitted. Without this column
     * `$schedule->prompt` would always return null and any cron job
     * relying on the relationship is broken.
     *
     * Done as a separate migration (rather than editing the
     * original) so anyone who has already applied the original
     * schema doesn't see a re-run failure.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->foreignId('prompt_id')
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['prompt_id']);
            $table->dropColumn('prompt_id');
        });
    }
};
