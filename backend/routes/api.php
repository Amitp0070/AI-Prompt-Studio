<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PostLogController as ApiPostLogController;
use App\Http\Controllers\Api\PromptController as ApiPromptController;
use App\Http\Controllers\Api\PublishController as ApiPublishController;
use App\Http\Controllers\Api\ScheduleController as ApiScheduleController;
use App\Http\Controllers\Api\SocialAccountController as ApiSocialAccountController;
use App\Http\Controllers\PromptController;
use Illuminate\Support\Facades\Route;

// Legacy single endpoint. Kept for backward compatibility — external
// callers issue a personal access token via tinker and pass it as
// `Authorization: Bearer <token>`.
Route::middleware(['auth:api', 'throttle:10,1'])->group(function () {
    Route::post('/generate', [PromptController::class, 'generate']);
});

// v1 JSON API consumed by the Next.js frontend (Passport bearer tokens).
Route::prefix('v1')->group(function () {
    // Public auth endpoints.
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Authenticated endpoints.
    Route::middleware('auth:api')->group(function () {
        Route::get('/user', [AuthController::class, 'user']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::put('/profile', [ProfileController::class, 'update']);

        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        // Analytics (Phase 4) — read-only aggregates over existing records.
        Route::get('/analytics/activity', [AnalyticsController::class, 'activity']);
        Route::get('/analytics/content', [AnalyticsController::class, 'content']);
        Route::get('/analytics/ai', [AnalyticsController::class, 'ai']);
        Route::get('/analytics/scheduling', [AnalyticsController::class, 'scheduling']);

        Route::get('/prompts', [ApiPromptController::class, 'index']);
        Route::post('/prompts', [ApiPromptController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/prompts/{prompt}', [ApiPromptController::class, 'show']);
        Route::put('/prompts/{prompt}', [ApiPromptController::class, 'update']);
        Route::delete('/prompts/{prompt}', [ApiPromptController::class, 'destroy']);
        // Phase 3 — content editing: AI refine (preview-only) + duplicate.
        Route::post('/prompts/{prompt}/refine', [ApiPromptController::class, 'refine'])->middleware('throttle:10,1');
        Route::post('/prompts/{prompt}/duplicate', [ApiPromptController::class, 'duplicate']);

        // Social accounts (Phase 2). Reuses the existing models, Form
        // Requests, and ownership rules from the web SocialAccountController.
        Route::get('/social-accounts', [ApiSocialAccountController::class, 'index']);
        Route::post('/social-accounts', [ApiSocialAccountController::class, 'store']);
        Route::get('/social-accounts/{social_account}', [ApiSocialAccountController::class, 'show']);
        Route::put('/social-accounts/{social_account}', [ApiSocialAccountController::class, 'update']);
        Route::delete('/social-accounts/{social_account}', [ApiSocialAccountController::class, 'destroy']);

        // Publish Center (Phase 2). Reuses PublishPromptRequest + SocialPostService.
        Route::post('/publish', [ApiPublishController::class, 'store']);
        Route::get('/post-logs', [ApiPostLogController::class, 'index']);

        // Recurring schedules (Phase 2). Same model + validation as the web
        // ScheduleController; active rows are dispatched by the post:social cron.
        Route::get('/schedules', [ApiScheduleController::class, 'index']);
        Route::post('/schedules', [ApiScheduleController::class, 'store']);
        Route::get('/schedules/{schedule}', [ApiScheduleController::class, 'show']);
        Route::put('/schedules/{schedule}', [ApiScheduleController::class, 'update']);
        Route::delete('/schedules/{schedule}', [ApiScheduleController::class, 'destroy']);
    });
});
