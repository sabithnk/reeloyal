<?php

namespace App\Observers;

use App\Models\LuckyDraw;
use App\Services\LuckyDrawService;
use Illuminate\Support\Facades\Log;

class LuckyDrawObserver
{
    protected $luckyDrawService;

    public function __construct(LuckyDrawService $luckyDrawService)
    {
        $this->luckyDrawService = $luckyDrawService;
    }

    /**
     * Handle the LuckyDraw "created" event.
     */
    public function created(LuckyDraw $luckyDraw)
    {
        try {
            // Schedule automatic execution if end date is set
            if ($luckyDraw->end_date) {
                // You might want to use Laravel's task scheduling here
                // to automatically execute the draw at the end date
            }

            Log::info('Lucky draw created', [
                'lucky_draw_id' => $luckyDraw->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle lucky draw creation', [
                'lucky_draw_id' => $luckyDraw->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the LuckyDraw "updated" event.
     */
    public function updated(LuckyDraw $luckyDraw)
    {
        try {
            // Check if end date was updated
            if ($luckyDraw->isDirty('end_date')) {
                // Reschedule automatic execution if needed
            }

            // Check if status was changed to completed
            if ($luckyDraw->isDirty('status') && $luckyDraw->status === 'completed') {
                // Handle post-completion tasks if needed
            }

            Log::info('Lucky draw updated', [
                'lucky_draw_id' => $luckyDraw->id,
                'changes' => $luckyDraw->getDirty()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle lucky draw update', [
                'lucky_draw_id' => $luckyDraw->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the LuckyDraw "deleted" event.
     */
    public function deleted(LuckyDraw $luckyDraw)
    {
        try {
            // Clean up lucky draw data
            // Note: We might want to keep the tickets for historical purposes
            // but mark them as invalid

            Log::info('Lucky draw deleted', [
                'lucky_draw_id' => $luckyDraw->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle lucky draw deletion', [
                'lucky_draw_id' => $luckyDraw->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 