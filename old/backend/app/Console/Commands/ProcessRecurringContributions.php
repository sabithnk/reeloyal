<?php

namespace App\Console\Commands;

use App\Services\RecurringContributionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessRecurringContributions extends Command
{
    protected $signature = 'contributions:process-recurring';
    protected $description = 'Process all due recurring contributions';

    protected $recurringContributionService;

    public function __construct(RecurringContributionService $recurringContributionService)
    {
        parent::__construct();
        $this->recurringContributionService = $recurringContributionService;
    }

    public function handle()
    {
        $this->info('Starting recurring contributions processing...');

        try {
            $this->recurringContributionService->processRecurringContributions();
            $this->info('Recurring contributions processed successfully.');
        } catch (\Exception $e) {
            $this->error('Failed to process recurring contributions: ' . $e->getMessage());
            Log::error('Failed to process recurring contributions: ' . $e->getMessage());
        }
    }
} 