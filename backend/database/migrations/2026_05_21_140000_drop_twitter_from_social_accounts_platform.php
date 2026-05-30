<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drops 'twitter' from social_accounts.platform.
 *
 * Twitter posting was never implemented (the previous code path
 * returned a static stub and logged status=success, lying to
 * users). Phase 4 removes both the enum value and the code in
 * PostPromptJob in the next commit.
 *
 * Existing twitter rows -- if any -- are deleted first so the
 * narrowed enum doesn't reject them on ALTER. The MySQL DB on
 * `main` has none; this is defensive for environments that ran
 * the original schema and added rows.
 *
 * SQLite (used in tests) doesn't enforce ENUM-style CHECK
 * constraints in the same way, and altering them requires a
 * full table rebuild. Application-level filtering (we removed
 * the twitter case from PostPromptJob's match) is sufficient
 * for the test suite.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('social_accounts')->where('platform', 'twitter')->delete();

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE social_accounts MODIFY platform ENUM('facebook','instagram','linkedin') NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE social_accounts MODIFY platform ENUM('facebook','instagram','twitter','linkedin') NOT NULL");
        }
    }
};
