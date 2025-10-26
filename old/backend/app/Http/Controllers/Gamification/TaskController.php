<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Display a listing of the user's tasks.
     */
    public function index(): View
    {
        $activeTasks = $this->gamificationService->getActiveTasks(auth()->user());

        return view('gamification.tasks.index', [
            'tasks' => $activeTasks
        ]);
    }

    /**
     * Update the progress of a task.
     */
    public function updateProgress(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'progress' => 'required|integer|min:0|max:100'
        ]);

        $userTask = $this->gamificationService->updateTaskProgress(
            auth()->user(),
            $task,
            $request->progress
        );

        return response()->json([
            'success' => true,
            'message' => 'Task progress updated successfully',
            'data' => [
                'progress' => $userTask->progress,
                'is_completed' => $userTask->is_completed,
                'completed_at' => $userTask->completed_at
            ]
        ]);
    }
} 