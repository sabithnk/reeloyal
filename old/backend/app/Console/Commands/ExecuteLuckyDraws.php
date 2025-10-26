<?php

namespace App\Console\Commands;

use App\Models\LuckyDraw;
use App\Services\LuckyDrawService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExecuteLuckyDraws extends Command
{
    protected $signature = 'gamification:execute-lucky-draws';
    protected $description = 'Execute completed lucky draws';

    protected $luckyDrawService;

    public function __construct(LuckyDrawService $luckyDrawService)
    {
        parent::__construct();
        $this->luckyDrawService = $luckyDrawService;
    }

    public function handle()
    {
        try {
            $this->info('Starting lucky draw execution...');

            // Get all completed lucky draws that haven't been executed
            $draws = LuckyDraw::where('status', 'completed')
                ->where('is_executed', false)
                ->where('end_date', '<=', now())
                ->get();

            if ($draws->isEmpty()) {
                $this->info('No lucky draws to execute.');
                return;
            }

            $this->info("Found {$draws->count()} lucky draws to execute.");

            foreach ($draws as $draw) {
                $this->info("Executing lucky draw #{$draw->id}: {$draw->title}");

                try {
                    $this->luckyDrawService->executeLuckyDraw($draw);
                    $this->info("Successfully executed lucky draw #{$draw->id}");
                } catch (\Exception $e) {
                    $this->error("Failed to execute lucky draw #{$draw->id}: {$e->getMessage()}");
                    Log::error('Failed to execute lucky draw', [
                        'lucky_draw_id' => $draw->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info('Lucky draw execution completed.');
        } catch (\Exception $e) {
            $this->error("An error occurred: {$e->getMessage()}");
            Log::error('Failed to execute lucky draws', [
                'error' => $e->getMessage()
            ]);
        }
    }
} 