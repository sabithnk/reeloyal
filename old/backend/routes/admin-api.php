// Business Hierarchy Admin Routes
Route::prefix('business-hierarchy')->middleware(['auth:sanctum', 'verified', 'admin'])->group(function () {
    Route::get('/', [BusinessHierarchyAdminController::class, 'index']);
    Route::post('/', [BusinessHierarchyAdminController::class, 'create']);
    Route::put('/{hierarchy}', [BusinessHierarchyAdminController::class, 'update']);
    Route::delete('/{hierarchy}', [BusinessHierarchyAdminController::class, 'destroy']);
    Route::get('/tree', [BusinessHierarchyAdminController::class, 'getHierarchyTree']);
});

// Referral Management Routes
Route::prefix('referrals')->group(function () {
    Route::get('stats', [ReferralController::class, 'getStats']);
    Route::get('tree', [ReferralController::class, 'getFullTree']);
    Route::get('rewards', [ReferralController::class, 'getRewards']);
    Route::get('disputes', [ReferralController::class, 'getDisputes']);
    Route::post('disputes/{dispute}/assign', [ReferralController::class, 'assignDispute']);
    Route::post('disputes/{dispute}/resolve', [ReferralController::class, 'resolveDispute']);
    Route::post('disputes/{dispute}/reject', [ReferralController::class, 'rejectDispute']);
    Route::get('dynamic-rankings', [ReferralController::class, 'getDynamicTreeRankings']);
}); 