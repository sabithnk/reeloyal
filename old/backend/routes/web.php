<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Gamification\TaskController;
use App\Http\Controllers\Admin\Gamification\BadgeController;
use App\Http\Controllers\Admin\Gamification\LuckyDrawController;
use App\Http\Controllers\Admin\Gamification\DashboardController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\ChapterAnalyticsController;
use App\Http\Controllers\Admin\ChapterEventController;
use App\Http\Controllers\Admin\EventResourceController;
use App\Http\Controllers\Admin\EventFeedbackController;
use App\Http\Controllers\Admin\EventBudgetController;
use App\Http\Controllers\Admin\EventLocationController;
use App\Http\Controllers\Admin\EventTemplateController;
use App\Http\Controllers\Admin\FinancialAccountController;
use App\Http\Controllers\Admin\FinancialTransactionController;
use App\Http\Controllers\Admin\FinancialCategoryController;
use App\Http\Controllers\Admin\FinancialBudgetController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\AnalyticsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['web', 'auth', 'admin'])->prefix('admin/gamification')->name('admin.gamification.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tasks
    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('tasks/{task}/reset', [TaskController::class, 'resetProgress'])->name('tasks.reset');

    // Badges
    Route::get('badges', [BadgeController::class, 'index'])->name('badges.index');
    Route::post('badges', [BadgeController::class, 'store'])->name('badges.store');
    Route::put('badges/{badge}', [BadgeController::class, 'update'])->name('badges.update');
    Route::delete('badges/{badge}', [BadgeController::class, 'destroy'])->name('badges.destroy');
    Route::post('badges/{badge}/revoke', [BadgeController::class, 'revoke'])->name('badges.revoke');

    // Lucky Draws
    Route::get('lucky-draws', [LuckyDrawController::class, 'index'])->name('lucky-draws.index');
    Route::post('lucky-draws', [LuckyDrawController::class, 'store'])->name('lucky-draws.store');
    Route::put('lucky-draws/{luckyDraw}', [LuckyDrawController::class, 'update'])->name('lucky-draws.update');
    Route::delete('lucky-draws/{luckyDraw}', [LuckyDrawController::class, 'destroy'])->name('lucky-draws.destroy');
    Route::post('lucky-draws/{luckyDraw}/draw', [LuckyDrawController::class, 'draw'])->name('lucky-draws.draw');
});

// User Gamification Routes
Route::middleware(['auth'])->prefix('gamification')->name('gamification.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tasks
    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('tasks/{task}/progress', [TaskController::class, 'updateProgress'])->name('tasks.progress');

    // Badges
    Route::get('badges', [BadgeController::class, 'index'])->name('badges.index');

    // Lucky Draws
    Route::get('lucky-draws', [LuckyDrawController::class, 'index'])->name('lucky-draws.index');
    Route::post('lucky-draws/{luckyDraw}/tickets', [LuckyDrawController::class, 'purchaseTicket'])->name('lucky-draws.purchase');
});

// Gamification Routes
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/gamification/dashboard', [GamificationController::class, 'dashboard'])
        ->name('gamification.dashboard');

    // Tasks
    Route::get('/gamification/tasks', [TaskController::class, 'index'])
        ->name('gamification.tasks');
    Route::post('/gamification/tasks/{task}/progress', [TaskController::class, 'updateProgress'])
        ->name('gamification.tasks.progress');

    // Badges
    Route::get('/gamification/badges', [BadgeController::class, 'index'])
        ->name('gamification.badges');

    // Lucky Draws
    Route::get('/gamification/lucky-draws', [LuckyDrawController::class, 'index'])
        ->name('gamification.lucky-draws');
    Route::post('/gamification/lucky-draws/{luckyDraw}/buy-ticket', [LuckyDrawController::class, 'buyTicket'])
        ->name('gamification.lucky-draws.buy-ticket');

    // Leaderboard
    Route::get('/gamification/leaderboard', [GamificationController::class, 'leaderboard'])
        ->name('gamification.leaderboard');
});

// Chapter Analytics Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Analytics Dashboard
    Route::get('/chapters/{chapter}/analytics', [ChapterAnalyticsController::class, 'dashboard'])
        ->name('chapters.analytics.dashboard');
    
    // Real-time Analytics
    Route::get('/chapters/{chapter}/analytics/realtime', [ChapterAnalyticsController::class, 'realtime'])
        ->name('chapters.analytics.realtime');
    
    // Performance Metrics
    Route::get('/chapters/{chapter}/analytics/performance', [ChapterAnalyticsController::class, 'performance'])
        ->name('chapters.analytics.performance');
    
    // Member Analytics
    Route::get('/chapters/{chapter}/analytics/members', [ChapterAnalyticsController::class, 'members'])
        ->name('chapters.analytics.members');
    
    // Event Analytics
    Route::get('/chapters/{chapter}/analytics/events', [ChapterAnalyticsController::class, 'events'])
        ->name('chapters.analytics.events');
    
    // Document Analytics
    Route::get('/chapters/{chapter}/analytics/documents', [ChapterAnalyticsController::class, 'documents'])
        ->name('chapters.analytics.documents');
    
    // Communication Analytics
    Route::get('/chapters/{chapter}/analytics/communication', [ChapterAnalyticsController::class, 'communication'])
        ->name('chapters.analytics.communication');
    
    // Report Generation
    Route::get('/chapters/{chapter}/analytics/export', [ChapterAnalyticsController::class, 'export'])
        ->name('chapters.analytics.export');
    
    // Custom Reports
    Route::post('/chapters/{chapter}/analytics/custom-report', [ChapterAnalyticsController::class, 'generateCustomReport'])
        ->name('chapters.analytics.custom-report');
});

// WebSocket Routes
Route::get('/ws/chapter-analytics', function () {
    return view('websocket');
});

// Chapter Event Management Routes
Route::middleware(['auth', 'verified'])->prefix('admin/chapters/{chapter}/events')->name('admin.chapters.events.')->group(function () {
    // Main Event Routes
    Route::get('/', [ChapterEventController::class, 'index'])->name('index');
    Route::get('/create', [ChapterEventController::class, 'create'])->name('create');
    Route::post('/', [ChapterEventController::class, 'store'])->name('store');
    Route::get('/{event}', [ChapterEventController::class, 'show'])->name('show');
    Route::get('/{event}/edit', [ChapterEventController::class, 'edit'])->name('edit');
    Route::put('/{event}', [ChapterEventController::class, 'update'])->name('update');
    Route::delete('/{event}', [ChapterEventController::class, 'destroy'])->name('destroy');
    Route::post('/{event}/publish', [ChapterEventController::class, 'publish'])->name('publish');
    Route::post('/{event}/cancel', [ChapterEventController::class, 'cancel'])->name('cancel');
    Route::post('/{event}/duplicate', [ChapterEventController::class, 'duplicate'])->name('duplicate');
    Route::get('/{event}/export', [ChapterEventController::class, 'export'])->name('export');
    Route::get('/calendar', [ChapterEventController::class, 'calendar'])->name('calendar');

    // Event Resources Routes
    Route::prefix('{event}/resources')->name('resources.')->group(function () {
        Route::get('/', [EventResourceController::class, 'index'])->name('index');
        Route::get('/create', [EventResourceController::class, 'create'])->name('create');
        Route::post('/', [EventResourceController::class, 'store'])->name('store');
        Route::get('/{resource}', [EventResourceController::class, 'show'])->name('show');
        Route::get('/{resource}/edit', [EventResourceController::class, 'edit'])->name('edit');
        Route::put('/{resource}', [EventResourceController::class, 'update'])->name('update');
        Route::delete('/{resource}', [EventResourceController::class, 'destroy'])->name('destroy');
        Route::get('/{resource}/download', [EventResourceController::class, 'download'])->name('download');
        Route::get('/{resource}/preview', [EventResourceController::class, 'preview'])->name('preview');
        Route::post('/{resource}/toggle-visibility', [EventResourceController::class, 'toggleVisibility'])->name('toggle-visibility');
    });

    // Event Feedback Routes
    Route::prefix('{event}/feedback')->name('feedback.')->group(function () {
        Route::get('/', [EventFeedbackController::class, 'index'])->name('index');
        Route::post('/', [EventFeedbackController::class, 'store'])->name('store');
        Route::get('/{feedback}', [EventFeedbackController::class, 'show'])->name('show');
        Route::put('/{feedback}', [EventFeedbackController::class, 'update'])->name('update');
        Route::delete('/{feedback}', [EventFeedbackController::class, 'destroy'])->name('destroy');
        Route::post('/{feedback}/toggle-visibility', [EventFeedbackController::class, 'toggleVisibility'])->name('toggle-visibility');
        Route::post('/{feedback}/responses', [EventFeedbackController::class, 'addResponse'])->name('responses.store');
        Route::get('/export', [EventFeedbackController::class, 'export'])->name('export');
    });

    // Event Budget Routes
    Route::prefix('{event}/budgets')->name('budgets.')->group(function () {
        Route::get('/', [EventBudgetController::class, 'index'])->name('index');
        Route::get('/create', [EventBudgetController::class, 'create'])->name('create');
        Route::post('/', [EventBudgetController::class, 'store'])->name('store');
        Route::get('/{budget}', [EventBudgetController::class, 'show'])->name('show');
        Route::get('/{budget}/edit', [EventBudgetController::class, 'edit'])->name('edit');
        Route::put('/{budget}', [EventBudgetController::class, 'update'])->name('update');
        Route::delete('/{budget}', [EventBudgetController::class, 'destroy'])->name('destroy');
        Route::post('/{budget}/approve', [EventBudgetController::class, 'approve'])->name('approve');
        Route::post('/{budget}/reject', [EventBudgetController::class, 'reject'])->name('reject');
        Route::post('/{budget}/mark-as-paid', [EventBudgetController::class, 'markAsPaid'])->name('mark-as-paid');
        Route::post('/{budget}/transactions', [EventBudgetController::class, 'addTransaction'])->name('transactions.store');
        Route::get('/export', [EventBudgetController::class, 'export'])->name('export');
    });

    // Event Location Routes
    Route::prefix('{event}/locations')->name('locations.')->group(function () {
        Route::get('/', [EventLocationController::class, 'index'])->name('index');
        Route::get('/create', [EventLocationController::class, 'create'])->name('create');
        Route::post('/', [EventLocationController::class, 'store'])->name('store');
        Route::get('/{location}', [EventLocationController::class, 'show'])->name('show');
        Route::get('/{location}/edit', [EventLocationController::class, 'edit'])->name('edit');
        Route::put('/{location}', [EventLocationController::class, 'update'])->name('update');
        Route::delete('/{location}', [EventLocationController::class, 'destroy'])->name('destroy');
        Route::post('/{location}/make-primary', [EventLocationController::class, 'makePrimary'])->name('make-primary');
        Route::delete('/{location}/images/{imageId}', [EventLocationController::class, 'deleteImage'])->name('images.destroy');
        Route::get('/export', [EventLocationController::class, 'export'])->name('export');
    });
});

// Event Template Routes
Route::middleware(['auth', 'verified'])->prefix('admin/chapters/events/templates')->name('admin.chapters.events.templates.')->group(function () {
    Route::get('/', [EventTemplateController::class, 'index'])->name('index');
    Route::get('/create', [EventTemplateController::class, 'create'])->name('create');
    Route::post('/', [EventTemplateController::class, 'store'])->name('store');
    Route::get('/{template}', [EventTemplateController::class, 'show'])->name('show');
    Route::get('/{template}/edit', [EventTemplateController::class, 'edit'])->name('edit');
    Route::put('/{template}', [EventTemplateController::class, 'update'])->name('update');
    Route::delete('/{template}', [EventTemplateController::class, 'destroy'])->name('destroy');
    Route::post('/{template}/toggle-visibility', [EventTemplateController::class, 'toggleVisibility'])->name('toggle-visibility');
    Route::post('/create-from-event/{eventId}', [EventTemplateController::class, 'createFromEvent'])->name('create-from-event');
    Route::get('/{template}/export', [EventTemplateController::class, 'export'])->name('export');
});

// Financial Management Routes
Route::middleware(['auth', 'verified'])->prefix('admin/financial')->name('admin.financial.')->group(function () {
    // Account Routes
    Route::get('accounts', [FinancialAccountController::class, 'index'])->name('accounts.index');
    Route::get('accounts/create', [FinancialAccountController::class, 'create'])->name('accounts.create');
    Route::post('accounts', [FinancialAccountController::class, 'store'])->name('accounts.store');
    Route::get('accounts/{account}', [FinancialAccountController::class, 'show'])->name('accounts.show');
    Route::get('accounts/{account}/edit', [FinancialAccountController::class, 'edit'])->name('accounts.edit');
    Route::put('accounts/{account}', [FinancialAccountController::class, 'update'])->name('accounts.update');
    Route::delete('accounts/{account}', [FinancialAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::get('accounts/{account}/export', [FinancialAccountController::class, 'export'])->name('accounts.export');
    Route::post('accounts/{account}/reconcile', [FinancialAccountController::class, 'reconcile'])->name('accounts.reconcile');

    // Transaction Routes
    Route::get('transactions', [FinancialTransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/create', [FinancialTransactionController::class, 'create'])->name('transactions.create');
    Route::post('transactions', [FinancialTransactionController::class, 'store'])->name('transactions.store');
    Route::get('transactions/{transaction}', [FinancialTransactionController::class, 'show'])->name('transactions.show');
    Route::get('transactions/{transaction}/edit', [FinancialTransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('transactions/{transaction}', [FinancialTransactionController::class, 'update'])->name('transactions.update');
    Route::delete('transactions/{transaction}', [FinancialTransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('transactions/{transaction}/approve', [FinancialTransactionController::class, 'approve'])->name('transactions.approve');
    Route::post('transactions/{transaction}/reject', [FinancialTransactionController::class, 'reject'])->name('transactions.reject');
    Route::post('transactions/{transaction}/reconcile', [FinancialTransactionController::class, 'reconcile'])->name('transactions.reconcile');
    Route::get('transactions/export', [FinancialTransactionController::class, 'export'])->name('transactions.export');

    // Category Routes
    Route::get('categories', [FinancialCategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/create', [FinancialCategoryController::class, 'create'])->name('categories.create');
    Route::post('categories', [FinancialCategoryController::class, 'store'])->name('categories.store');
    Route::get('categories/{category}', [FinancialCategoryController::class, 'show'])->name('categories.show');
    Route::get('categories/{category}/edit', [FinancialCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('categories/{category}', [FinancialCategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [FinancialCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('categories/{category}/export', [FinancialCategoryController::class, 'export'])->name('categories.export');

    // Budget Routes
    Route::get('budgets', [FinancialBudgetController::class, 'index'])->name('budgets.index');
    Route::get('budgets/create', [FinancialBudgetController::class, 'create'])->name('budgets.create');
    Route::post('budgets', [FinancialBudgetController::class, 'store'])->name('budgets.store');
    Route::get('budgets/{budget}', [FinancialBudgetController::class, 'show'])->name('budgets.show');
    Route::get('budgets/{budget}/edit', [FinancialBudgetController::class, 'edit'])->name('budgets.edit');
    Route::put('budgets/{budget}', [FinancialBudgetController::class, 'update'])->name('budgets.update');
    Route::delete('budgets/{budget}', [FinancialBudgetController::class, 'destroy'])->name('budgets.destroy');
    Route::post('budgets/{budget}/approve', [FinancialBudgetController::class, 'approve'])->name('budgets.approve');
    Route::post('budgets/{budget}/reject', [FinancialBudgetController::class, 'reject'])->name('budgets.reject');
    Route::post('budgets/{budget}/close', [FinancialBudgetController::class, 'close'])->name('budgets.close');
    Route::get('budgets/{budget}/export', [FinancialBudgetController::class, 'export'])->name('budgets.export');
});

// Admin Routes
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    // Chapter Management Routes
    Route::get('/chapters', [ChapterController::class, 'index'])->name('admin.chapters.index');
    Route::get('/chapters/{chapter}', [ChapterController::class, 'show'])->name('admin.chapters.show');
    Route::get('/chapters/{chapter}/edit', [ChapterController::class, 'edit'])->name('admin.chapters.edit');
});

// Analytics Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/analytics/dashboard/{chapter}', [AnalyticsController::class, 'dashboard'])
        ->name('analytics.dashboard');
});

// Admin Web Routes (temporarily without auth for testing)
Route::prefix('admin')->name('admin.')->group(function () {
    // Main Admin Dashboard
    Route::get('/dashboard', function () {
        return view('admin.gamification.dashboard');
    })->name('dashboard');

    // Gamification Routes
    Route::prefix('gamification')->name('gamification.')->group(function () {
        Route::get('/', function () {
            return view('admin.gamification.dashboard');
        })->name('dashboard');

        Route::get('/tasks/create', function () {
            return view('admin.gamification.tasks.create');
        })->name('tasks.create');

        Route::get('/badges/create', function () {
            return view('admin.gamification.badges.create');
        })->name('badges.create');

        Route::get('/lucky-draws/create', function () {
            return view('admin.gamification.lucky-draws.create');
        })->name('lucky-draws.create');

        Route::get('/settings', function () {
            return view('admin.gamification.settings');
        })->name('settings');
    });

    // Members Routes
    Route::get('/members', function () {
        return view('admin.members.index');
    })->name('members.index');

    // Businesses Routes
    Route::get('/businesses', function () {
        return view('admin.businesses.index');
    })->name('businesses.index');

    // Reports Routes
    Route::get('/reports', function () {
        return view('admin.reports.index');
    })->name('reports.index');

    // Settings Routes
    Route::get('/settings', function () {
        return view('admin.settings.index');
    })->name('settings.index');
});

// Simple login route for testing (temporary)
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

// Simple logout route for testing (temporary)
Route::get('/logout', function () {
    auth()->logout();
    return redirect('/');
})->name('logout');
