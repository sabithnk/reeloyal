<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationTask;
use App\Models\GamificationTaskCompletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GamificationTaskController extends Controller
{
    public function index()
    {
        $tasks = GamificationTask::withCount('completions')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalTasks = GamificationTask::count();
        $activeTasks = GamificationTask::where('status', 'active')->count();
        $totalCompletions = GamificationTaskCompletion::count();
        $totalPoints = GamificationTaskCompletion::sum('points_earned');

        $categoryDistribution = GamificationTask::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->get();

        $categoryLabels = $categoryDistribution->pluck('category')->map(function($category) {
            return ucfirst($category);
        });
        $categoryData = $categoryDistribution->pluck('count');

        $recentCompletions = GamificationTaskCompletion::with(['user', 'task'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('admin.gamification.tasks.index', compact(
            'tasks',
            'totalTasks',
            'activeTasks',
            'totalCompletions',
            'totalPoints',
            'categoryLabels',
            'categoryData',
            'recentCompletions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:profile,social,purchase,referral,review,other',
            'points' => 'required|integer|min:0',
            'completion_criteria' => 'required|string',
            'frequency' => 'required|in:once,daily,weekly,monthly',
            'status' => 'required|in:active,inactive',
        ]);

        $task = GamificationTask::create($validated);

        return redirect()->route('admin.gamification.tasks.index')
            ->with('success', 'Task created successfully.');
    }

    public function show(GamificationTask $task)
    {
        $task->load(['completions' => function($query) {
            $query->latest();
        }]);

        $task->completions_count = $task->completions->count();
        $task->points_awarded = $task->completions->sum('points_earned');
        $task->last_completion = $task->completions->first()?->created_at;

        return response()->json($task);
    }

    public function edit(GamificationTask $task)
    {
        return response()->json($task);
    }

    public function update(Request $request, GamificationTask $task)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:profile,social,purchase,referral,review,other',
            'points' => 'required|integer|min:0',
            'completion_criteria' => 'required|string',
            'frequency' => 'required|in:once,daily,weekly,monthly',
            'status' => 'required|in:active,inactive',
        ]);

        $task->update($validated);

        return redirect()->route('admin.gamification.tasks.index')
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(GamificationTask $task)
    {
        // Delete all completions
        $task->completions()->delete();
        
        // Delete the task
        $task->delete();

        return redirect()->route('admin.gamification.tasks.index')
            ->with('success', 'Task deleted successfully.');
    }
} 