<?php

namespace App\Services;

use App\Models\BackupSchedule;
use App\Models\Backup;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BackupScheduleService
{
    /**
     * Create a new backup schedule
     */
    public function createSchedule(array $data): BackupSchedule
    {
        try {
            $schedule = BackupSchedule::create([
                'name' => $data['name'],
                'type' => $data['type'],
                'frequency' => $data['frequency'],
                'time' => $data['time'],
                'retention_days' => $data['retention_days'],
                'includes_database' => $data['includes_database'] ?? true,
                'includes_files' => $data['includes_files'] ?? true,
                'includes_config' => $data['includes_config'] ?? true,
                'includes_logs' => $data['includes_logs'] ?? true,
                'is_active' => $data['is_active'] ?? true,
                'next_run' => $this->calculateNextRun($data['frequency'], $data['time'])
            ]);

            Log::info('Backup schedule created', ['schedule_id' => $schedule->id]);
            return $schedule;
        } catch (\Exception $e) {
            Log::error('Failed to create backup schedule: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing backup schedule
     */
    public function updateSchedule(BackupSchedule $schedule, array $data): BackupSchedule
    {
        try {
            $schedule->update([
                'name' => $data['name'] ?? $schedule->name,
                'type' => $data['type'] ?? $schedule->type,
                'frequency' => $data['frequency'] ?? $schedule->frequency,
                'time' => $data['time'] ?? $schedule->time,
                'retention_days' => $data['retention_days'] ?? $schedule->retention_days,
                'includes_database' => $data['includes_database'] ?? $schedule->includes_database,
                'includes_files' => $data['includes_files'] ?? $schedule->includes_files,
                'includes_config' => $data['includes_config'] ?? $schedule->includes_config,
                'includes_logs' => $data['includes_logs'] ?? $schedule->includes_logs,
                'is_active' => $data['is_active'] ?? $schedule->is_active,
                'next_run' => $this->calculateNextRun(
                    $data['frequency'] ?? $schedule->frequency,
                    $data['time'] ?? $schedule->time
                )
            ]);

            Log::info('Backup schedule updated', ['schedule_id' => $schedule->id]);
            return $schedule;
        } catch (\Exception $e) {
            Log::error('Failed to update backup schedule: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calculate next run time based on frequency and time
     */
    protected function calculateNextRun(string $frequency, string $time): Carbon
    {
        $now = Carbon::now();
        $time = Carbon::parse($time);

        switch ($frequency) {
            case 'hourly':
                return $now->addHour()->startOfHour();
            
            case 'daily':
                return $now->addDay()->setTimeFrom($time);
            
            case 'weekly':
                return $now->addWeek()->setTimeFrom($time);
            
            case 'monthly':
                return $now->addMonth()->setTimeFrom($time);
            
            default:
                throw new \Exception('Invalid frequency: ' . $frequency);
        }
    }

    /**
     * Get all active schedules
     */
    public function getActiveSchedules(): array
    {
        return BackupSchedule::active()
            ->orderBy('next_run')
            ->get()
            ->toArray();
    }

    /**
     * Get schedule history
     */
    public function getScheduleHistory(BackupSchedule $schedule, int $limit = 10): array
    {
        return Backup::where('schedule_id', $schedule->id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get schedule statistics
     */
    public function getScheduleStats(BackupSchedule $schedule): array
    {
        $totalBackups = Backup::where('schedule_id', $schedule->id)->count();
        $successfulBackups = Backup::where('schedule_id', $schedule->id)
            ->where('status', 'completed')
            ->count();
        $failedBackups = Backup::where('schedule_id', $schedule->id)
            ->where('status', 'failed')
            ->count();

        return [
            'total_backups' => $totalBackups,
            'successful_backups' => $successfulBackups,
            'failed_backups' => $failedBackups,
            'success_rate' => $totalBackups > 0 ? ($successfulBackups / $totalBackups) * 100 : 0,
            'last_backup' => Backup::where('schedule_id', $schedule->id)
                ->latest()
                ->first()
                ?->created_at,
            'next_run' => $schedule->next_run
        ];
    }

    /**
     * Process due schedules
     */
    public function processDueSchedules(): array
    {
        $dueSchedules = BackupSchedule::active()
            ->where('next_run', '<=', now())
            ->get();

        $results = [];
        foreach ($dueSchedules as $schedule) {
            try {
                // Create backup
                $backup = Backup::create([
                    'name' => $schedule->name . ' - ' . now()->format('Y-m-d H:i:s'),
                    'type' => $schedule->type,
                    'schedule_id' => $schedule->id,
                    'includes_database' => $schedule->includes_database,
                    'includes_files' => $schedule->includes_files,
                    'includes_config' => $schedule->includes_config,
                    'includes_logs' => $schedule->includes_logs
                ]);

                // Update schedule
                $schedule->update([
                    'last_run' => now(),
                    'next_run' => $this->calculateNextRun($schedule->frequency, $schedule->time)
                ]);

                $results[] = [
                    'schedule_id' => $schedule->id,
                    'backup_id' => $backup->id,
                    'status' => 'success'
                ];
            } catch (\Exception $e) {
                Log::error('Failed to process schedule: ' . $e->getMessage(), [
                    'schedule_id' => $schedule->id
                ]);

                $results[] = [
                    'schedule_id' => $schedule->id,
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Clean up old backups based on retention policy
     */
    public function cleanupOldBackups(): array
    {
        $schedules = BackupSchedule::all();
        $results = [];

        foreach ($schedules as $schedule) {
            try {
                $cutoffDate = now()->subDays($schedule->retention_days);
                $oldBackups = Backup::where('schedule_id', $schedule->id)
                    ->where('created_at', '<', $cutoffDate)
                    ->get();

                foreach ($oldBackups as $backup) {
                    // Delete backup file
                    if ($backup->filename) {
                        \Storage::delete('backups/' . $backup->filename);
                    }

                    // Delete backup record
                    $backup->delete();
                }

                $results[] = [
                    'schedule_id' => $schedule->id,
                    'deleted_count' => $oldBackups->count(),
                    'status' => 'success'
                ];
            } catch (\Exception $e) {
                Log::error('Failed to cleanup old backups: ' . $e->getMessage(), [
                    'schedule_id' => $schedule->id
                ]);

                $results[] = [
                    'schedule_id' => $schedule->id,
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }
} 