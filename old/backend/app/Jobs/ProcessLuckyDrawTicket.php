<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\LuckyDraw;
use App\Services\GamificationService;

class ProcessLuckyDrawTicket implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $luckyDraw;

    public function __construct(User $user, LuckyDraw $luckyDraw)
    {
        $this->user = $user;
        $this->luckyDraw = $luckyDraw;
    }

    public function handle(GamificationService $gamificationService)
    {
        $gamificationService->purchaseLuckyDrawTicket($this->user, $this->luckyDraw);
    }
} 