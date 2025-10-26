<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Task;
use App\Services\GamificationService;

class ProcessTaskCompletion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $task;
    protected $progress;

    public function __construct(User $user, Task $task, int $progress)
    {
        $this->user = $user;
        $this->task = $task;
        $this->progress = $progress;
    }

    public function handle(GamificationService $gamificationService)
    {
        $gamificationService->updateTaskProgress($this->user, $this->task, $this->progress);
    }
} 