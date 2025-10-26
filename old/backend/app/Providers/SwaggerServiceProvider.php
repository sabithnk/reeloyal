<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class SwaggerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../vendor/darkaonline/l5-swagger/config/l5-swagger.php' => config_path('l5-swagger.php'),
        ], 'l5-swagger-config');

        $this->publishes([
            __DIR__.'/../../vendor/darkaonline/l5-swagger/resources/views' => resource_path('views/vendor/l5-swagger'),
        ], 'l5-swagger-views');

        $this->publishes([
            __DIR__.'/../../vendor/darkaonline/l5-swagger/public' => public_path('vendor/l5-swagger'),
        ], 'l5-swagger-assets');
    }
} 