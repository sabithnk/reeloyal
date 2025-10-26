// Gamification Admin Routes
Route::middleware(['auth', 'admin'])->prefix('gamification')->name('admin.gamification.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [GamificationController::class, 'dashboard'])
        ->name('dashboard');

    // Tasks
    Route::resource('tasks', TaskController::class);
    Route::post('/tasks/{task}/toggle', [TaskController::class, 'toggle'])
        ->name('tasks.toggle');

    // Badges
    Route::resource('badges', BadgeController::class);
    Route::post('/badges/{badge}/toggle', [BadgeController::class, 'toggle'])
        ->name('badges.toggle');

    // Lucky Draws
    Route::resource('lucky-draws', LuckyDrawController::class);
    Route::post('/lucky-draws/{luckyDraw}/toggle', [LuckyDrawController::class, 'toggle'])
        ->name('lucky-draws.toggle');
    Route::post('/lucky-draws/{luckyDraw}/draw-winners', [LuckyDrawController::class, 'drawWinners'])
        ->name('lucky-draws.draw-winners');

    // Settings
    Route::get('/settings', [GamificationController::class, 'settings'])
        ->name('settings');
    Route::post('/settings', [GamificationController::class, 'updateSettings'])
        ->name('settings.update');

    // Reports
    Route::get('/reports', [GamificationController::class, 'reports'])
        ->name('reports');
    Route::get('/reports/export', [GamificationController::class, 'exportReport'])
        ->name('reports.export');
});

// Gamification Settings Routes
Route::prefix('gamification/settings')->group(function () {
    Route::get('/', [GamificationSettingsController::class, 'index'])
        ->name('admin.gamification.settings.index');
    Route::put('/', [GamificationSettingsController::class, 'update'])
        ->name('admin.gamification.settings.update');
    Route::get('/get', [GamificationSettingsController::class, 'getSettings'])
        ->name('admin.gamification.settings.get');
});

// Gamification Reports
Route::get('/gamification/reports', [GamificationReportsController::class, 'index'])
    ->name('admin.gamification.reports');
Route::get('/gamification/reports/points-chart', [GamificationReportsController::class, 'getPointsChartData'])
    ->name('admin.gamification.reports.points-chart');
Route::get('/gamification/reports/export', [GamificationReportsController::class, 'export'])
    ->name('admin.gamification.reports.export');

// User Activity Reports
Route::get('/gamification/reports/user-activity', [GamificationReportsController::class, 'userActivity'])
    ->name('admin.gamification.reports.user-activity');
Route::get('/gamification/reports/user-export', [GamificationReportsController::class, 'exportUserReport'])
    ->name('admin.gamification.reports.user-export');

// Comparative Analytics
Route::get('/gamification/reports/comparative', [GamificationReportsController::class, 'comparative'])
    ->name('admin.gamification.reports.comparative');
Route::get('/gamification/reports/comparative-export', [GamificationReportsController::class, 'exportComparativeReport'])
    ->name('admin.gamification.reports.comparative-export');

// A/B Testing Routes
Route::prefix('gamification/ab-testing')->group(function () {
    Route::get('/', [GamificationABTestingController::class, 'index'])
        ->name('admin.gamification.ab-testing.index');
    Route::post('/', [GamificationABTestingController::class, 'store'])
        ->name('admin.gamification.ab-testing.store');
    Route::get('/{test}/results', [GamificationABTestingController::class, 'getResults'])
        ->name('admin.gamification.ab-testing.results');
    Route::post('/{test}/end', [GamificationABTestingController::class, 'endTest'])
        ->name('admin.gamification.ab-testing.end');
    Route::post('/{test}/apply', [GamificationABTestingController::class, 'applyWinner'])
        ->name('admin.gamification.ab-testing.apply');
    Route::get('/{test}/export', [GamificationABTestingController::class, 'exportResults'])
        ->name('admin.gamification.ab-testing.export');
});

// Gamification Analytics Routes
Route::prefix('gamification/reports')->group(function () {
    Route::get('/analytics', [GamificationAnalyticsController::class, 'getAnalytics'])
        ->name('admin.gamification.reports.analytics');
    Route::get('/export', [GamificationAnalyticsController::class, 'exportReport'])
        ->name('admin.gamification.reports.export');
});

Route::prefix('gamification/leaderboard')->name('gamification.leaderboard.')->group(function () {
    Route::get('/', [GamificationLeaderboardController::class, 'index'])->name('index');
    Route::post('/', [GamificationLeaderboardController::class, 'store'])->name('store');
    Route::get('/{id}', [GamificationLeaderboardController::class, 'show'])->name('show');
    Route::put('/{id}', [GamificationLeaderboardController::class, 'update'])->name('update');
    Route::delete('/{id}', [GamificationLeaderboardController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/export', [GamificationLeaderboardController::class, 'export'])->name('export');
});

Route::prefix('gamification/rewards')->name('gamification.rewards.')->group(function () {
    Route::get('/', [GamificationRewardController::class, 'index'])->name('index');
    Route::post('/', [GamificationRewardController::class, 'store'])->name('store');
    Route::get('/{reward}', [GamificationRewardController::class, 'show'])->name('show');
    Route::get('/{reward}/edit', [GamificationRewardController::class, 'edit'])->name('edit');
    Route::put('/{reward}', [GamificationRewardController::class, 'update'])->name('update');
    Route::delete('/{reward}', [GamificationRewardController::class, 'destroy'])->name('destroy');
});

Route::prefix('gamification/tasks')->name('gamification.tasks.')->group(function () {
    Route::get('/', [GamificationTaskController::class, 'index'])->name('index');
    Route::post('/', [GamificationTaskController::class, 'store'])->name('store');
    Route::get('/{id}', [GamificationTaskController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [GamificationTaskController::class, 'edit'])->name('edit');
    Route::put('/{id}', [GamificationTaskController::class, 'update'])->name('update');
    Route::delete('/{id}', [GamificationTaskController::class, 'destroy'])->name('destroy');
});

// Gamification Badges
Route::prefix('gamification/badges')->name('gamification.badges.')->group(function () {
    Route::get('/', [GamificationBadgeController::class, 'index'])->name('index');
    Route::post('/', [GamificationBadgeController::class, 'store'])->name('store');
    Route::get('/{badge}', [GamificationBadgeController::class, 'show'])->name('show');
    Route::get('/{badge}/edit', [GamificationBadgeController::class, 'edit'])->name('edit');
    Route::put('/{badge}', [GamificationBadgeController::class, 'update'])->name('update');
    Route::delete('/{badge}', [GamificationBadgeController::class, 'destroy'])->name('destroy');
});

// Gamification Points
Route::prefix('gamification/points')->name('gamification.points.')->group(function () {
    Route::get('/', [GamificationPointsController::class, 'index'])->name('index');
    Route::post('/', [GamificationPointsController::class, 'store'])->name('store');
    Route::get('/{rule}', [GamificationPointsController::class, 'show'])->name('show');
    Route::get('/{rule}/edit', [GamificationPointsController::class, 'edit'])->name('edit');
    Route::put('/{rule}', [GamificationPointsController::class, 'update'])->name('update');
    Route::delete('/{rule}', [GamificationPointsController::class, 'destroy'])->name('destroy');
});

// Gamification Levels
Route::prefix('gamification/levels')->name('gamification.levels.')->group(function () {
    Route::get('/', [GamificationLevelController::class, 'index'])->name('index');
    Route::post('/', [GamificationLevelController::class, 'store'])->name('store');
    Route::get('/{level}', [GamificationLevelController::class, 'show'])->name('show');
    Route::get('/{level}/edit', [GamificationLevelController::class, 'edit'])->name('edit');
    Route::put('/{level}', [GamificationLevelController::class, 'update'])->name('update');
    Route::delete('/{level}', [GamificationLevelController::class, 'destroy'])->name('destroy');
});

// Gamification Notifications
Route::prefix('gamification/notifications')->name('gamification.notifications.')->group(function () {
    Route::get('/', [GamificationNotificationController::class, 'index'])->name('index');
    Route::post('/', [GamificationNotificationController::class, 'store'])->name('store');
    Route::get('/{notification}', [GamificationNotificationController::class, 'show'])->name('show');
    Route::get('/{notification}/edit', [GamificationNotificationController::class, 'edit'])->name('edit');
    Route::put('/{notification}', [GamificationNotificationController::class, 'update'])->name('update');
    Route::delete('/{notification}', [GamificationNotificationController::class, 'destroy'])->name('destroy');
});

// Lucky Draws
Route::prefix('gamification/lucky-draws')->name('gamification.lucky-draws.')->group(function () {
    Route::get('/', [GamificationLuckyDrawController::class, 'index'])->name('index');
    Route::post('/', [GamificationLuckyDrawController::class, 'store'])->name('store');
    Route::get('/{luckyDraw}', [GamificationLuckyDrawController::class, 'show'])->name('show');
    Route::get('/{luckyDraw}/edit', [GamificationLuckyDrawController::class, 'edit'])->name('edit');
    Route::put('/{luckyDraw}', [GamificationLuckyDrawController::class, 'update'])->name('update');
    Route::delete('/{luckyDraw}', [GamificationLuckyDrawController::class, 'destroy'])->name('destroy');
    Route::get('/{luckyDraw}/preview-winners', [GamificationLuckyDrawController::class, 'previewWinners'])->name('preview-winners');
    Route::post('/{luckyDraw}/winners', [GamificationLuckyDrawController::class, 'selectWinners'])->name('select-winners');
});

// Business Hierarchy Management
Route::prefix('business/hierarchy')->name('business.hierarchy.')->group(function () {
    Route::get('/', [BusinessHierarchyController::class, 'index'])->name('index');
    Route::post('/', [BusinessHierarchyController::class, 'store'])->name('store');
    Route::get('/{hierarchy}', [BusinessHierarchyController::class, 'show'])->name('show');
    Route::get('/{hierarchy}/edit', [BusinessHierarchyController::class, 'edit'])->name('edit');
    Route::put('/{hierarchy}', [BusinessHierarchyController::class, 'update'])->name('update');
    Route::delete('/{hierarchy}', [BusinessHierarchyController::class, 'destroy'])->name('destroy');
    Route::post('/{hierarchy}/approve', [BusinessHierarchyController::class, 'approve'])->name('approve');
    Route::post('/{hierarchy}/reject', [BusinessHierarchyController::class, 'reject'])->name('reject');
    Route::post('/{hierarchy}/suspend', [BusinessHierarchyController::class, 'suspend'])->name('suspend');
});

// Contribution Management Routes
Route::middleware(['auth', 'admin'])->group(function () {
    Route::prefix('contributions')->group(function () {
        Route::get('/', [ContributionController::class, 'index'])->name('admin.contributions.index');
        Route::get('/data', [ContributionController::class, 'getContributions'])->name('admin.contributions.data');
        Route::get('/stats', [ContributionController::class, 'getContributionStats'])->name('admin.contributions.stats');
        Route::post('/', [ContributionController::class, 'store'])->name('admin.contributions.store');
        Route::get('/{contribution}', [ContributionController::class, 'show'])->name('admin.contributions.show');
        Route::put('/{contribution}', [ContributionController::class, 'update'])->name('admin.contributions.update');
        Route::delete('/{contribution}', [ContributionController::class, 'destroy'])->name('admin.contributions.destroy');
        
        // Status Management
        Route::put('/{contribution}/complete', [ContributionController::class, 'markAsCompleted'])->name('admin.contributions.complete');
        Route::put('/{contribution}/fail', [ContributionController::class, 'markAsFailed'])->name('admin.contributions.fail');
        Route::put('/{contribution}/refund', [ContributionController::class, 'refund'])->name('admin.contributions.refund');
        
        // Receipt Management
        Route::post('/{contribution}/receipt', [ContributionController::class, 'uploadReceipt'])->name('admin.contributions.receipt.upload');
        Route::delete('/{contribution}/receipt', [ContributionController::class, 'deleteReceipt'])->name('admin.contributions.receipt.delete');
        
        // Export
        Route::get('/export', [ContributionController::class, 'export'])->name('admin.contributions.export');
    });
});

// Recurring Contributions
Route::prefix('recurring-contributions')->name('recurring-contributions.')->group(function () {
    Route::get('/', [RecurringContributionController::class, 'index'])->name('index');
    Route::get('/create', [RecurringContributionController::class, 'create'])->name('create');
    Route::post('/', [RecurringContributionController::class, 'store'])->name('store');
    Route::get('/{recurringContribution}', [RecurringContributionController::class, 'show'])->name('show');
    Route::get('/{recurringContribution}/edit', [RecurringContributionController::class, 'edit'])->name('edit');
    Route::put('/{recurringContribution}', [RecurringContributionController::class, 'update'])->name('update');
    Route::delete('/{recurringContribution}', [RecurringContributionController::class, 'destroy'])->name('destroy');
    Route::post('/{recurringContribution}/pause', [RecurringContributionController::class, 'pause'])->name('pause');
    Route::post('/{recurringContribution}/resume', [RecurringContributionController::class, 'resume'])->name('resume');
    Route::get('/data/contributions', [RecurringContributionController::class, 'getRecurringContributions'])->name('data.contributions');
    Route::get('/data/stats', [RecurringContributionController::class, 'getRecurringContributionStats'])->name('data.stats');
}); 