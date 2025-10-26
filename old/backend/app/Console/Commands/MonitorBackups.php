<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BackupMonitoringService;
use Illuminate\Support\Facades\Log;

class MonitorBackups extends Command
{
    protected $signature = 'backups:monitor';
    protected $description = 'Monitor backup system status and send alerts if necessary';

    protected $monitoringService;

    public function __construct(BackupMonitoringService $monitoringService)
    {
        parent::__construct();
        $this->monitoringService = $monitoringService;
    }

    public function handle()
    {
        $this->info('Starting backup system monitoring...');

        try {
            $status = $this->monitoringService->monitor();
            
            // Log monitoring results
            Log::info('Backup monitoring completed', [
                'timestamp' => $status['timestamp'],
                'alerts' => $status['alerts']
            ]);

            // Display results in console
            $this->displayResults($status);

            // Return appropriate exit code
            return count(array_filter($status['alerts'], fn($alert) => $alert['level'] === 'error')) > 0 ? 1 : 0;
        } catch (\Exception $e) {
            Log::error('Backup monitoring failed: ' . $e->getMessage());
            $this->error('Monitoring failed: ' . $e->getMessage());
            return 1;
        }
    }

    protected function displayResults(array $status)
    {
        $this->info("\nBackup System Status Report");
        $this->info("Generated at: " . $status['timestamp']->format('Y-m-d H:i:s'));
        
        $this->info("\nStorage Status:");
        $this->info("- Usage: " . round($status['storage']['usage_percentage'], 2) . "%");
        $this->info("- Status: " . $status['storage']['status']);

        $this->info("\nBackup Status:");
        $this->info("- Total Backups: " . $status['backups']['total_backups']);
        $this->info("- Recent Backups: " . $status['backups']['recent_backups']);
        $this->info("- Failed Backups: " . $status['backups']['failed_backups']);
        $this->info("- Status: " . $status['backups']['status']);

        $this->info("\nSchedule Status:");
        $this->info("- Active Schedules: " . $status['schedules']['active_schedules']);
        $this->info("- Due Schedules: " . $status['schedules']['due_schedules']);
        $this->info("- Status: " . $status['schedules']['status']);

        $this->info("\nVerification Status:");
        $this->info("- Verified Backups: " . $status['verification']['total_verified']);
        $this->info("- Unverified Backups: " . $status['verification']['total_unverified']);
        $this->info("- Recent Failures: " . $status['verification']['recent_failures']);
        $this->info("- Status: " . $status['verification']['status']);

        if (!empty($status['alerts'])) {
            $this->warn("\nAlerts Generated:");
            foreach ($status['alerts'] as $alert) {
                $this->warn("- [" . strtoupper($alert['level']) . "] " . $alert['message']);
            }
        } else {
            $this->info("\nNo alerts generated.");
        }
    }
} 