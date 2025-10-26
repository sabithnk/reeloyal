<?php

namespace App\Console\Commands;

use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Console\Command;

class DrawLuckyDrawWinners extends Command
{
    protected $signature = 'gamification:draw-winners {lucky_draw_id?}';
    protected $description = 'Draw winners for active lucky draws';

    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        parent::__construct();
        $this->gamificationService = $gamificationService;
    }

    public function handle()
    {
        $luckyDrawId = $this->argument('lucky_draw_id');

        if ($luckyDrawId) {
            $luckyDraw = LuckyDraw::findOrFail($luckyDrawId);
            $this->drawWinnersForLuckyDraw($luckyDraw);
        } else {
            $luckyDraws = LuckyDraw::where('is_active', true)
                ->where('end_date', '<=', now())
                ->get();

            if ($luckyDraws->isEmpty()) {
                $this->info('No lucky draws ready for drawing winners.');
                return;
            }

            $bar = $this->output->createProgressBar(count($luckyDraws));

            foreach ($luckyDraws as $luckyDraw) {
                $this->drawWinnersForLuckyDraw($luckyDraw);
                $bar->advance();
            }

            $bar->finish();
            $this->info("\nLucky draw winners drawn successfully!");
        }
    }

    protected function drawWinnersForLuckyDraw(LuckyDraw $luckyDraw)
    {
        try {
            $winners = $this->gamificationService->drawWinners($luckyDraw);
            
            $this->info("\nWinners for {$luckyDraw->name}:");
            foreach ($winners as $winner) {
                $this->line("- {$winner->name} ({$winner->email})");
            }
        } catch (\Exception $e) {
            $this->error("Error drawing winners for {$luckyDraw->name}: {$e->getMessage()}");
        }
    }
} 