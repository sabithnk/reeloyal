<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\Admin\Gamification\DashboardController;
use App\Http\Controllers\Admin\Gamification\TaskController;
use App\Http\Controllers\Admin\Gamification\BadgeController;
use App\Http\Controllers\Admin\Gamification\LuckyDrawController;

// User Routes
Route::middleware(['auth', 'gamification'])->group(function () {
    Route::get('/gamification', [GamificationController::class, 'index'])->name('gamification.index');
    Route::get('/gamification/tasks', [GamificationController::class, 'tasks'])->name('gamification.tasks');
    Route::get('/gamification/badges', [GamificationController::class, 'badges'])->name('gamification.badges');
    Route::get('/gamification/lucky-draws', [GamificationController::class, 'luckyDraws'])->name('gamification.lucky-draws');
    
    Route::post('/gamification/tasks/{task}/progress', [GamificationController::class, 'updateTaskProgress'])->name('gamification.tasks.progress');
    Route::post('/gamification/lucky-draws/{luckyDraw}/tickets', [GamificationController::class, 'purchaseTicket'])->name('gamification.lucky-draws.tickets');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::prefix('gamification')->name('gamification.')->group(function () {
        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/activities', [DashboardController::class, 'activities'])->name('activities');

        // Tasks
        Route::resource('tasks', TaskController::class);
        Route::post('tasks/{task}/reset', [TaskController::class, 'reset'])->name('tasks.reset');

        // Badges
        Route::resource('badges', BadgeController::class);
        Route::post('badges/{badge}/revoke', [BadgeController::class, 'revoke'])->name('badges.revoke');

        // Lucky Draws
        Route::resource('lucky-draws', LuckyDrawController::class);
        Route::post('lucky-draws/{luckyDraw}/draw', [LuckyDrawController::class, 'draw'])->name('lucky-draws.draw');
    });
}); 