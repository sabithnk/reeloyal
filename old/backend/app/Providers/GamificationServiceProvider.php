<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\GamificationService;

class GamificationServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(GamificationService::class, function ($app) {
            return new GamificationService(
                $app->make(\App\Services\GamificationActivityService::class),
                $app->make(\App\Services\WalletService::class),
                $app->make(\App\Services\WalletOperationService::class)
            );
        });
    }

    public function boot()
    {
        // Register gamification routes
        $this->loadRoutesFrom(__DIR__.'/../../routes/gamification.php');

        // Register gamification views
        $this->loadViewsFrom(__DIR__.'/../../resources/views/gamification', 'gamification');

        // Publish gamification assets
        $this->publishes([
            __DIR__.'/../../resources/views/gamification' => resource_path('views/gamification'),
            __DIR__.'/../../public/gamification' => public_path('gamification'),
        ], 'gamification');
    }
} 