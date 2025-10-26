<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Services\UserService;
use App\Services\BusinessService;
use App\Services\WalletService;
use App\Services\ChapterService;
use App\Models\User;
use App\Models\Business;
use App\Models\Wallet;
use App\Models\Chapter;
use App\Models\Transaction;
use App\Models\LuckyDraw;
use App\Observers\UserObserver;
use App\Observers\TransactionObserver;
use App\Observers\LuckyDrawObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(UserService::class, function ($app) {
            return new UserService(new User());
        });

        $this->app->singleton(BusinessService::class, function ($app) {
            return new BusinessService(new Business());
        });

        $this->app->singleton(WalletService::class, function ($app) {
            return new WalletService(new Wallet());
        });

        $this->app->singleton(ChapterService::class, function ($app) {
            return new ChapterService(
                $app->make(\App\Services\UserVerificationService::class),
                $app->make(\App\Services\NotificationService::class),
                $app->make(\App\Services\CommunicationService::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fix for MySQL key length issue
        Schema::defaultStringLength(191);

        // Register observers
        User::observe(UserObserver::class);
        Transaction::observe(TransactionObserver::class);
        LuckyDraw::observe(LuckyDrawObserver::class);
    }
}
