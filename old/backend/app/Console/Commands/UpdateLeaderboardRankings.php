<?php

namespace App\Console\Commands;

use App\Models\Leaderboard;
use App\Services\LeaderboardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateLeaderboardRankings extends Command
{
    protected $signature = 'gamification:update-leaderboards';
    protected $description = 'Update leaderboard rankings';

    protected $leaderboardService;

    public function __construct(LeaderboardService $leaderboardService)
    {
        parent::__construct();
        $this->leaderboardService = $leaderboardService;
    }

    public function handle()
    {
        try {
            $this->info('Starting leaderboard updates...');

            // Get all active leaderboards
            $leaderboards = Leaderboard::where('is_active', true)
                ->where('end_date', '>', now())
                ->get();

            if ($leaderboards->isEmpty()) {
                $this->info('No active leaderboards to update.');
                return;
            }

            $this->info("Found {$leaderboards->count()} leaderboards to update.");

            foreach ($leaderboards as $leaderboard) {
                $this->info("Updating leaderboard #{$leaderboard->id}: {$leaderboard->title}");

                try {
                    $this->leaderboardService->updateLeaderboardRankings($leaderboard);
                    $this->info("Successfully updated leaderboard #{$leaderboard->id}");
                } catch (\Exception $e) {
                    $this->error("Failed to update leaderboard #{$leaderboard->id}: {$e->getMessage()}");
                    Log::error('Failed to update leaderboard', [
                        'leaderboard_id' => $leaderboard->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info('Leaderboard updates completed.');
        } catch (\Exception $e) {
            $this->error("An error occurred: {$e->getMessage()}");
            Log::error('Failed to update leaderboards', [
                'error' => $e->getMessage()
            ]);
        }
    }
} 