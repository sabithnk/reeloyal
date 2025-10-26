<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BackupSchedule;
use App\Models\Backup;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessBackupSchedules extends Command
{
    protected $signature = 'backups:process-schedules';
    protected $description = 'Process scheduled backups';

    public function handle()
    {
        $this->info('Processing backup schedules...');

        $schedules = BackupSchedule::active()
            ->due()
            ->get();

        foreach ($schedules as $schedule) {
            try {
                $this->info("Processing schedule: {$schedule->name}");

                // Create backup
                $backup = new Backup([
                    'name' => $schedule->name . ' - ' . Carbon::now()->format('Y-m-d H:i:s'),
                    'type' => $schedule->type,
                    'description' => "Automated backup from schedule: {$schedule->name}",
                    'status' => 'in_progress'
                ]);
                $backup->save();

                // Generate backup filename
                $filename = 'backup_' . $backup->id . '_' . time() . '.zip';
                $backup->filename = $filename;
                $backup->save();

                // Create backup in background
                dispatch(function () use ($backup, $schedule) {
                    try {
                        $zip = new \ZipArchive();
                        $zipPath = storage_path('app/backups/' . $backup->filename);

                        if ($zip->open($zipPath, \ZipArchive::CREATE) === TRUE) {
                            // Backup database if requested
                            if ($schedule->include_database) {
                                $this->backupDatabase($zip);
                            }

                            // Backup files if requested
                            if ($schedule->include_files) {
                                $this->backupFiles($zip);
                            }

                            // Backup config if requested
                            if ($schedule->include_config) {
                                $this->backupConfig($zip);
                            }

                            // Backup logs if requested
                            if ($schedule->include_logs) {
                                $this->backupLogs($zip);
                            }

                            $zip->close();

                            // Update backup record
                            $backup->status = 'completed';
                            $backup->size = filesize($zipPath);
                            $backup->save();

                            // Clean up old backups
                            $this->cleanupOldBackups($schedule->retention_days);
                        } else {
                            throw new \Exception('Failed to create zip file');
                        }
                    } catch (\Exception $e) {
                        Log::error('Error creating scheduled backup: ' . $e->getMessage());
                        $backup->status = 'failed';
                        $backup->error_message = $e->getMessage();
                        $backup->save();
                    }
                })->afterResponse();

                // Update schedule
                $schedule->updateLastRun();
                $schedule->calculateNextRun();

                $this->info("Schedule processed successfully: {$schedule->name}");
            } catch (\Exception $e) {
                Log::error("Error processing schedule {$schedule->name}: " . $e->getMessage());
                $this->error("Failed to process schedule: {$schedule->name}");
            }
        }

        $this->info('Backup schedules processed successfully.');
    }

    private function backupDatabase($zip)
    {
        $filename = 'database_' . date('Y-m-d_H-i-s') . '.sql';
        $path = storage_path('app/backups/' . $filename);

        // Export database
        $command = sprintf(
            'mysqldump -u%s -p%s %s > %s',
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password'),
            config('database.connections.mysql.database'),
            $path
        );
        exec($command);

        $zip->addFile($path, 'database.sql');
    }

    private function backupFiles($zip)
    {
        $publicPath = public_path();
        $this->addDirectoryToZip($zip, $publicPath, 'public');
    }

    private function backupConfig($zip)
    {
        $configPath = config_path();
        $this->addDirectoryToZip($zip, $configPath, 'config');
    }

    private function backupLogs($zip)
    {
        $logPath = storage_path('logs');
        $this->addDirectoryToZip($zip, $logPath, 'logs');
    }

    private function addDirectoryToZip($zip, $path, $prefix)
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = $prefix . '/' . substr($filePath, strlen($path) + 1);
                $zip->addFile($filePath, $relativePath);
            }
        }
    }

    private function cleanupOldBackups($retentionDays)
    {
        $cutoffDate = now()->subDays($retentionDays);
        $oldBackups = Backup::where('created_at', '<', $cutoffDate)
            ->where('status', 'completed')
            ->get();

        foreach ($oldBackups as $backup) {
            if ($backup->filename) {
                \Storage::delete('backups/' . $backup->filename);
            }
            $backup->delete();
        }
    }
} 