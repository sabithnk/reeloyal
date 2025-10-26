<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\RestoreHistory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use ZipArchive;

class BackupRestoreService
{
    protected $tempPath;
    protected $backupPath;

    public function __construct()
    {
        $this->tempPath = storage_path('app/temp/restore');
        $this->backupPath = storage_path('app/backups');
    }

    /**
     * Restore a backup
     */
    public function restore(Backup $backup, array $options = []): array
    {
        try {
            // Create restore history record
            $history = RestoreHistory::create([
                'backup_id' => $backup->id,
                'status' => 'in_progress',
                'options' => $options,
                'started_at' => now()
            ]);

            // Verify backup before restore
            if (!$this->verifyBackup($backup)) {
                throw new \Exception('Backup verification failed');
            }

            // Extract backup
            $extractPath = $this->extractBackup($backup);

            // Perform restore based on options
            $this->performRestore($backup, $extractPath, $options);

            // Update history
            $history->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            // Cleanup
            $this->cleanup($extractPath);

            return [
                'success' => true,
                'message' => 'Backup restored successfully',
                'history_id' => $history->id
            ];
        } catch (\Exception $e) {
            Log::error('Backup restore failed: ' . $e->getMessage());
            
            if (isset($history)) {
                $history->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at' => now()
                ]);
            }

            return [
                'success' => false,
                'message' => 'Backup restore failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Verify backup before restore
     */
    protected function verifyBackup(Backup $backup): bool
    {
        if (!$backup->isVerified()) {
            throw new \Exception('Backup is not verified');
        }

        if (!Storage::exists('backups/' . $backup->filename)) {
            throw new \Exception('Backup file not found');
        }

        return true;
    }

    /**
     * Extract backup to temporary directory
     */
    protected function extractBackup(Backup $backup): string
    {
        $extractPath = $this->tempPath . '/' . uniqid();
        
        if (!file_exists($extractPath)) {
            mkdir($extractPath, 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($this->backupPath . '/' . $backup->filename) !== true) {
            throw new \Exception('Failed to open backup archive');
        }

        $zip->extractTo($extractPath);
        $zip->close();

        return $extractPath;
    }

    /**
     * Perform restore based on options
     */
    protected function performRestore(Backup $backup, string $extractPath, array $options): void
    {
        // Restore database if included
        if ($backup->includes_database && (!isset($options['components']) || in_array('database', $options['components']))) {
            $this->restoreDatabase($extractPath);
        }

        // Restore files if included
        if ($backup->includes_files && (!isset($options['components']) || in_array('files', $options['components']))) {
            $this->restoreFiles($extractPath);
        }

        // Restore config if included
        if ($backup->includes_config && (!isset($options['components']) || in_array('config', $options['components']))) {
            $this->restoreConfig($extractPath);
        }

        // Restore logs if included
        if ($backup->includes_logs && (!isset($options['components']) || in_array('logs', $options['components']))) {
            $this->restoreLogs($extractPath);
        }
    }

    /**
     * Restore database
     */
    protected function restoreDatabase(string $extractPath): void
    {
        $sqlFile = $extractPath . '/database.sql';
        if (!file_exists($sqlFile)) {
            throw new \Exception('Database backup file not found');
        }

        // Read and execute SQL file
        $sql = file_get_contents($sqlFile);
        DB::unprepared($sql);
    }

    /**
     * Restore files
     */
    protected function restoreFiles(string $extractPath): void
    {
        $filesPath = $extractPath . '/files';
        if (!is_dir($filesPath)) {
            throw new \Exception('Files backup directory not found');
        }

        // Restore files to their original locations
        $this->copyDirectory($filesPath, storage_path('app'));
    }

    /**
     * Restore config
     */
    protected function restoreConfig(string $extractPath): void
    {
        $configPath = $extractPath . '/config';
        if (!is_dir($configPath)) {
            throw new \Exception('Config backup directory not found');
        }

        // Restore config files
        $this->copyDirectory($configPath, config_path());
    }

    /**
     * Restore logs
     */
    protected function restoreLogs(string $extractPath): void
    {
        $logsPath = $extractPath . '/logs';
        if (!is_dir($logsPath)) {
            throw new \Exception('Logs backup directory not found');
        }

        // Restore log files
        $this->copyDirectory($logsPath, storage_path('logs'));
    }

    /**
     * Copy directory recursively
     */
    protected function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $dir = opendir($source);
        while (($file = readdir($dir)) !== false) {
            if ($file != '.' && $file != '..') {
                $src = $source . '/' . $file;
                $dst = $destination . '/' . $file;

                if (is_dir($src)) {
                    $this->copyDirectory($src, $dst);
                } else {
                    copy($src, $dst);
                }
            }
        }
        closedir($dir);
    }

    /**
     * Cleanup temporary files
     */
    protected function cleanup(string $extractPath): void
    {
        if (is_dir($extractPath)) {
            $this->deleteDirectory($extractPath);
        }
    }

    /**
     * Delete directory recursively
     */
    protected function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = array_diff(scandir($directory), ['.', '..']);
        foreach ($files as $file) {
            $path = $directory . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }

    /**
     * Get restore history
     */
    public function getHistory(int $limit = 10): array
    {
        return RestoreHistory::with('backup')
            ->latest()
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get restore status
     */
    public function getStatus(int $historyId): array
    {
        $history = RestoreHistory::with('backup')->findOrFail($historyId);
        
        return [
            'id' => $history->id,
            'backup' => $history->backup,
            'status' => $history->status,
            'options' => $history->options,
            'started_at' => $history->started_at,
            'completed_at' => $history->completed_at,
            'error_message' => $history->error_message
        ];
    }
} 