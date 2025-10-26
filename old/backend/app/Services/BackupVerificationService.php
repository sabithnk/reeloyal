<?php

namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use ZipArchive;
use Exception;

class BackupVerificationService
{
    /**
     * Verify a backup's integrity
     */
    public function verify(Backup $backup): array
    {
        try {
            if (!$backup->filename || !Storage::exists('backups/' . $backup->filename)) {
                throw new Exception('Backup file not found');
            }

            $path = storage_path('app/backups/' . $backup->filename);
            $verification = [
                'file_exists' => true,
                'file_size' => filesize($path),
                'file_size_matches' => filesize($path) === $backup->size,
                'zip_integrity' => false,
                'database_backup' => false,
                'files_backup' => false,
                'config_backup' => false,
                'logs_backup' => false,
                'verification_date' => now(),
                'is_valid' => false
            ];

            // Check ZIP integrity
            $zip = new ZipArchive();
            if ($zip->open($path) === TRUE) {
                $verification['zip_integrity'] = true;

                // Check for required components
                $verification['database_backup'] = $zip->locateName('database.sql') !== false;
                $verification['files_backup'] = $zip->locateName('public/') !== false;
                $verification['config_backup'] = $zip->locateName('config/') !== false;
                $verification['logs_backup'] = $zip->locateName('logs/') !== false;

                $zip->close();
            }

            // Determine overall validity
            $verification['is_valid'] = $verification['file_exists'] &&
                $verification['file_size_matches'] &&
                $verification['zip_integrity'] &&
                $verification['database_backup'];

            // Update backup record
            $backup->verification_status = $verification['is_valid'] ? 'verified' : 'failed';
            $backup->verification_date = $verification['verification_date'];
            $backup->verification_details = $verification;
            $backup->save();

            return $verification;
        } catch (Exception $e) {
            Log::error('Backup verification failed: ' . $e->getMessage());
            
            $verification = [
                'file_exists' => false,
                'error' => $e->getMessage(),
                'verification_date' => now(),
                'is_valid' => false
            ];

            // Update backup record
            $backup->verification_status = 'failed';
            $backup->verification_date = $verification['verification_date'];
            $backup->verification_details = $verification;
            $backup->save();

            return $verification;
        }
    }

    /**
     * Verify database backup integrity
     */
    public function verifyDatabaseBackup(string $sqlContent): bool
    {
        try {
            // Check for basic SQL structure
            if (!preg_match('/^-- MySQL dump/i', $sqlContent)) {
                return false;
            }

            // Check for essential tables
            $requiredTables = ['users', 'businesses', 'wallets', 'transactions'];
            foreach ($requiredTables as $table) {
                if (strpos($sqlContent, "CREATE TABLE `$table`") === false) {
                    return false;
                }
            }

            return true;
        } catch (Exception $e) {
            Log::error('Database backup verification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify file backup integrity
     */
    public function verifyFileBackup(ZipArchive $zip): bool
    {
        try {
            $requiredFiles = [
                'public/index.php',
                'public/css/',
                'public/js/',
                'public/images/'
            ];

            foreach ($requiredFiles as $file) {
                if ($zip->locateName($file) === false) {
                    return false;
                }
            }

            return true;
        } catch (Exception $e) {
            Log::error('File backup verification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify config backup integrity
     */
    public function verifyConfigBackup(ZipArchive $zip): bool
    {
        try {
            $requiredConfigs = [
                'config/app.php',
                'config/database.php',
                'config/auth.php'
            ];

            foreach ($requiredConfigs as $config) {
                if ($zip->locateName($config) === false) {
                    return false;
                }
            }

            return true;
        } catch (Exception $e) {
            Log::error('Config backup verification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify log backup integrity
     */
    public function verifyLogBackup(ZipArchive $zip): bool
    {
        try {
            // Check for recent log files
            $logFiles = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                if (strpos($filename, 'logs/') === 0) {
                    $logFiles[] = $filename;
                }
            }

            return !empty($logFiles);
        } catch (Exception $e) {
            Log::error('Log backup verification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate verification report
     */
    public function generateReport(Backup $backup): array
    {
        $verification = $backup->verification_details ?? $this->verify($backup);

        return [
            'backup_id' => $backup->id,
            'backup_name' => $backup->name,
            'verification_date' => $verification['verification_date'],
            'is_valid' => $verification['is_valid'],
            'details' => [
                'file_checks' => [
                    'file_exists' => $verification['file_exists'] ?? false,
                    'file_size_matches' => $verification['file_size_matches'] ?? false,
                    'zip_integrity' => $verification['zip_integrity'] ?? false
                ],
                'content_checks' => [
                    'database_backup' => $verification['database_backup'] ?? false,
                    'files_backup' => $verification['files_backup'] ?? false,
                    'config_backup' => $verification['config_backup'] ?? false,
                    'logs_backup' => $verification['logs_backup'] ?? false
                ]
            ],
            'error' => $verification['error'] ?? null
        ];
    }
} 