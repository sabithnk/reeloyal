<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Badge;
use App\Services\GamificationService;

class CheckBadgeAchievements extends Command
{
    protected $signature = 'gamification:check-badges';
    protected $description = 'Check and award badges to users based on their achievements';

    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        parent::__construct();
        $this->gamificationService = $gamificationService;
    }

    public function handle()
    {
        $this->info('Starting badge achievement check...');

        $users = User::all();
        $bar = $this->output->createProgressBar(count($users));

        foreach ($users as $user) {
            $this->gamificationService->checkBadgeAchievements($user);
            $bar->advance();
        }

        $bar->finish();
        $this->info("\nBadge achievement check completed!");
    }
} 