<?php

namespace App\Console\Commands;

use App\Models\LuckyDraw;
use App\Models\Leaderboard;
use App\Models\LuckyDrawTicket;
use App\Models\LeaderboardEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CleanupGamificationData extends Command
{
    protected $signature = 'gamification:cleanup {--days=30 : Number of days to keep data}';
    protected $description = 'Clean up expired gamification data';

    public function handle()
    {
        try {
            $days = $this->option('days');
            $cutoffDate = Carbon::now()->subDays($days);

            $this->info("Starting cleanup of gamification data older than {$days} days...");

            // Clean up expired lucky draws
            $this->cleanupLuckyDraws($cutoffDate);

            // Clean up expired leaderboards
            $this->cleanupLeaderboards($cutoffDate);

            // Clean up expired tickets
            $this->cleanupLuckyDrawTickets($cutoffDate);

            // Clean up expired leaderboard entries
            $this->cleanupLeaderboardEntries($cutoffDate);

            $this->info('Gamification data cleanup completed.');
        } catch (\Exception $e) {
            $this->error("An error occurred: {$e->getMessage()}");
            Log::error('Failed to cleanup gamification data', [
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function cleanupLuckyDraws($cutoffDate)
    {
        try {
            $count = LuckyDraw::where('end_date', '<', $cutoffDate)
                ->where('is_active', false)
                ->delete();

            $this->info("Cleaned up {$count} expired lucky draws.");
        } catch (\Exception $e) {
            $this->error("Failed to cleanup lucky draws: {$e->getMessage()}");
            Log::error('Failed to cleanup lucky draws', [
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function cleanupLeaderboards($cutoffDate)
    {
        try {
            $count = Leaderboard::where('end_date', '<', $cutoffDate)
                ->where('is_active', false)
                ->delete();

            $this->info("Cleaned up {$count} expired leaderboards.");
        } catch (\Exception $e) {
            $this->error("Failed to cleanup leaderboards: {$e->getMessage()}");
            Log::error('Failed to cleanup leaderboards', [
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function cleanupLuckyDrawTickets($cutoffDate)
    {
        try {
            $count = LuckyDrawTicket::where('created_at', '<', $cutoffDate)
                ->where('is_winner', false)
                ->delete();

            $this->info("Cleaned up {$count} expired lucky draw tickets.");
        } catch (\Exception $e) {
            $this->error("Failed to cleanup lucky draw tickets: {$e->getMessage()}");
            Log::error('Failed to cleanup lucky draw tickets', [
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function cleanupLeaderboardEntries($cutoffDate)
    {
        try {
            $count = LeaderboardEntry::where('created_at', '<', $cutoffDate)
                ->delete();

            $this->info("Cleaned up {$count} expired leaderboard entries.");
        } catch (\Exception $e) {
            $this->error("Failed to cleanup leaderboard entries: {$e->getMessage()}");
            Log::error('Failed to cleanup leaderboard entries', [
                'error' => $e->getMessage()
            ]);
        }
    }
} 