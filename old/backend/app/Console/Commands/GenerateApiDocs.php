<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class GenerateApiDocs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:docs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate API documentation using L5-Swagger';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Generating API documentation...');

        // Clear the cache
        $this->call('config:clear');
        $this->call('cache:clear');

        // Generate the documentation
        $this->call('l5-swagger:generate');

        $this->info('API documentation generated successfully!');
        $this->info('You can access the documentation at: ' . config('app.url') . '/api/documentation');
    }
} 