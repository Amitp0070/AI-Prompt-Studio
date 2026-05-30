<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds author_urn to social_accounts.
 *
 * LinkedIn UGC Posts require an "author" field shaped as
 * "urn:li:person:<member-id>". The previous code hardcoded
 * "urn:li:person:YOUR_LINKEDIN_ID" which guaranteed every
 * LinkedIn post failed silently. This column lets each
 * SocialAccount carry its own URN.
 *
 * Stored nullable because Facebook / Instagram rows don't need
 * it. Validation requires it when platform=linkedin (added in
 * StoreSocialAccountRequest / UpdateSocialAccountRequest).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->string('author_urn')->nullable()->after('page_id');
        });
    }

    public function down(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropColumn('author_urn');
        });
    }
};
