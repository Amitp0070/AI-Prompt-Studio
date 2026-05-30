<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Resource schemas for the platform's owned models. These describe
 * the shape consumers receive when reading a single resource (e.g.
 * GET /social-accounts/{id}) or a list (GET /social-accounts).
 *
 * Note: web routes return HTML, not JSON, so these schemas aren't
 * directly returned by the runtime today. They serve two purposes:
 *
 *   1. They document the persistent domain shape — useful even if
 *      the wire format is HTML.
 *   2. They're forward-compatible with Phase 7 + Phase 8 JSON API
 *      mirrors. When those land, the schemas are already here.
 *
 * Attribute-only doc classes; no runtime code.
 */
#[OA\Schema(
    schema: 'SocialAccountResource',
    type: 'object',
    required: ['id', 'platform', 'page_id', 'created_at'],
    description: 'A user-connected social platform. `access_token` is encrypted at rest and NEVER serialized.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 7),
        new OA\Property(property: 'platform', type: 'string', enum: ['facebook', 'instagram', 'linkedin'], example: 'facebook'),
        new OA\Property(property: 'page_id', type: 'string', example: '123456789012345', description: 'Platform-specific page/profile identifier. For Facebook: page ID. For Instagram: IG business account ID. For LinkedIn: organization URN suffix.'),
        new OA\Property(property: 'author_urn', type: 'string', nullable: true, example: 'urn:li:person:abc123', description: 'LinkedIn-only. Required when platform=linkedin; null otherwise.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
    ],
)]
#[OA\Schema(
    schema: 'ScheduleResource',
    type: 'object',
    required: ['id', 'prompt_id', 'post_time', 'is_active', 'created_at'],
    description: 'A recurring time-of-day posting schedule. The post:social Artisan command (`everyMinute()`) reads active schedules and dispatches PostPromptJob for matching minutes.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 3),
        new OA\Property(property: 'prompt_id', type: 'integer', example: 42, description: 'The prompt this schedule re-posts.'),
        new OA\Property(property: 'post_time', type: 'string', format: 'time', example: '09:30:00', description: 'Time-of-day (HH:MM:SS) at which to dispatch. Server local time.'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true, description: 'Disabled schedules are skipped by the cron command.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
    ],
)]
#[OA\Schema(
    schema: 'PostLogResource',
    type: 'object',
    required: ['id', 'prompt_id', 'platform', 'status', 'created_at'],
    description: 'A per-attempt event log row. One row per (account × prompt × attempt). Multiple rows per publication when retries fire.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 101),
        new OA\Property(property: 'prompt_id', type: 'integer', example: 42),
        new OA\Property(property: 'platform', type: 'string', example: 'facebook'),
        new OA\Property(property: 'response', type: 'string', nullable: true, example: '{"id":"123_456","post_id":"page_123_456"}', description: 'Platform raw response (success) or exception message (failure) or `[DRY RUN]` (when SOCIAL_POSTING_DRY_RUN=true).'),
        new OA\Property(property: 'status', type: 'string', enum: ['success', 'failed'], example: 'success'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
    ],
)]
#[OA\Schema(
    schema: 'UserResource',
    type: 'object',
    required: ['id', 'name', 'email'],
    description: 'Authenticated user shape. `password` and `remember_token` are never serialized.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Ada Lovelace'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
        new OA\Property(property: 'email_verified_at', type: 'string', format: 'date-time', nullable: true, example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
    ],
)]
class Resources
{
}
