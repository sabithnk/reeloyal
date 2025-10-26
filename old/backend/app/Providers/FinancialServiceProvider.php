<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Financial\AccountService;
use App\Services\Financial\TransactionService;
use App\Services\Financial\CategoryService;
use App\Services\Financial\BudgetService;
use App\Services\Financial\ReportService;

class FinancialServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Commented out due to missing or incorrect service classes
        // $this->app->singleton(AccountService::class, function ($app) {
        //     return new AccountService();
        // });

        // $this->app->singleton(TransactionService::class, function ($app) {
        //     return new TransactionService();
        // });

        // $this->app->singleton(CategoryService::class, function ($app) {
        //     return new CategoryService();
        // });

        // $this->app->singleton(BudgetService::class, function ($app) {
        //     return new BudgetService();
        // });

        // $this->app->singleton(ReportService::class, function ($app) {
        //     return new ReportService();
        // });
    }

    public function boot()
    {
        // Register observers - commented out due to missing files
        // \App\Models\FinancialAccount::observe(\App\Observers\FinancialAccountObserver::class);
        // \App\Models\FinancialTransaction::observe(\App\Observers\FinancialTransactionObserver::class);
        // \App\Models\FinancialCategory::observe(\App\Observers\FinancialCategoryObserver::class);
        // \App\Models\FinancialBudget::observe(\App\Observers\FinancialBudgetObserver::class);
        // \App\Models\FinancialBudgetItem::observe(\App\Observers\FinancialBudgetItemObserver::class);

        // Register event listeners - commented out due to missing files
        // $this->app['events']->listen('financial.account.created', \App\Listeners\FinancialAccountCreatedListener::class);
        // $this->app['events']->listen('financial.account.updated', \App\Listeners\FinancialAccountUpdatedListener::class);
        // $this->app['events']->listen('financial.account.deleted', \App\Listeners\FinancialAccountDeletedListener::class);

        // $this->app['events']->listen('financial.transaction.created', \App\Listeners\FinancialTransactionCreatedListener::class);
        // $this->app['events']->listen('financial.transaction.updated', \App\Listeners\FinancialTransactionUpdatedListener::class);
        // $this->app['events']->listen('financial.transaction.deleted', \App\Listeners\FinancialTransactionDeletedListener::class);
        // $this->app['events']->listen('financial.transaction.approved', \App\Listeners\FinancialTransactionApprovedListener::class);
        // $this->app['events']->listen('financial.transaction.rejected', \App\Listeners\FinancialTransactionRejectedListener::class);
        // $this->app['events']->listen('financial.transaction.reconciled', \App\Listeners\FinancialTransactionReconciledListener::class);

        // $this->app['events']->listen('financial.category.created', \App\Listeners\FinancialCategoryCreatedListener::class);
        // $this->app['events']->listen('financial.category.updated', \App\Listeners\FinancialCategoryUpdatedListener::class);
        // $this->app['events']->listen('financial.category.deleted', \App\Listeners\FinancialCategoryDeletedListener::class);

        // $this->app['events']->listen('financial.budget.created', \App\Listeners\FinancialBudgetCreatedListener::class);
        // $this->app['events']->listen('financial.budget.updated', \App\Listeners\FinancialBudgetUpdatedListener::class);
        // $this->app['events']->listen('financial.budget.deleted', \App\Listeners\FinancialBudgetDeletedListener::class);
        // $this->app['events']->listen('financial.budget.approved', \App\Listeners\FinancialBudgetApprovedListener::class);
        // $this->app['events']->listen('financial.budget.rejected', \App\Listeners\FinancialBudgetRejectedListener::class);
        // $this->app['events']->listen('financial.budget.closed', \App\Listeners\FinancialBudgetClosedListener::class);
    }
} 