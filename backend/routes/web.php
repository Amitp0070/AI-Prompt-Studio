<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PostLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromptManagementController;
use App\Http\Controllers\PublishController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SocialAccountController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Public health/monitoring endpoint (Phase 5). No auth — used by uptime
// monitors / load balancers. Reports app + database + queue status.
Route::get('/health', [HealthController::class, 'check'])->name('health');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Prompts: list / create / store / show / destroy
    // No edit/update -- a generated prompt is immutable; users delete + regenerate.
    Route::resource('prompts', PromptManagementController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    Route::resource('social-accounts', SocialAccountController::class)
        ->parameters(['social-accounts' => 'social_account']);

    Route::resource('schedules', ScheduleController::class);

    // Publish Center: manual selective publishing flow.
    Route::get('/publish', [PublishController::class, 'index'])->name('publish.index');
    Route::post('/publish', [PublishController::class, 'store'])->name('publish.store');

    Route::get('/post-logs', [PostLogController::class, 'index'])->name('post-logs.index');
});

require __DIR__.'/auth.php';
