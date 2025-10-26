<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChapterEvent;
use App\Models\EventFeedback;
use Illuminate\Http\Request;

class EventFeedbackController extends Controller
{
    public function index(ChapterEvent $event)
    {
        $feedback = $event->feedback()
            ->with('user')
            ->latest()
            ->paginate(10);

        $stats = [
            'average_rating' => $event->feedback()->avg('rating'),
            'total_feedback' => $event->feedback()->count(),
            'recommendation_rate' => $event->feedback()->where('would_recommend', true)->count() / max($event->feedback()->count(), 1) * 100,
            'rating_distribution' => $event->feedback()
                ->selectRaw('rating, COUNT(*) as count')
                ->groupBy('rating')
                ->orderBy('rating')
                ->get()
                ->pluck('count', 'rating')
                ->toArray()
        ];

        return view('admin.chapters.events.feedback.index', compact('event', 'feedback', 'stats'));
    }

    public function show(ChapterEvent $event, EventFeedback $feedback)
    {
        $feedback->load('user', 'responses.user');

        return view('admin.chapters.events.feedback.show', compact('event', 'feedback'));
    }

    public function store(Request $request, ChapterEvent $event)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'content' => 'required|string',
            'is_anonymous' => 'boolean',
            'is_public' => 'boolean',
            'categories' => 'nullable|array',
            'suggestions' => 'nullable|string',
            'would_recommend' => 'boolean'
        ]);

        $validated['user_id'] = auth()->id();
        $validated['submitted_at'] = now();

        $feedback = $event->feedback()->create($validated);

        return redirect()
            ->route('admin.chapters.events.feedback.show', [$event, $feedback])
            ->with('success', 'Feedback submitted successfully.');
    }

    public function update(Request $request, ChapterEvent $event, EventFeedback $feedback)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'is_public' => 'boolean'
        ]);

        $feedback->update($validated);

        return redirect()
            ->route('admin.chapters.events.feedback.show', [$event, $feedback])
            ->with('success', 'Feedback updated successfully.');
    }

    public function destroy(ChapterEvent $event, EventFeedback $feedback)
    {
        $feedback->delete();

        return redirect()
            ->route('admin.chapters.events.feedback.index', $event)
            ->with('success', 'Feedback deleted successfully.');
    }

    public function toggleVisibility(ChapterEvent $event, EventFeedback $feedback)
    {
        $feedback->update(['is_public' => !$feedback->is_public]);

        return redirect()
            ->route('admin.chapters.events.feedback.show', [$event, $feedback])
            ->with('success', 'Feedback visibility updated successfully.');
    }

    public function addResponse(Request $request, ChapterEvent $event, EventFeedback $feedback)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'is_public' => 'boolean'
        ]);

        $validated['user_id'] = auth()->id();
        $validated['responded_at'] = now();

        $feedback->responses()->create($validated);

        return redirect()
            ->route('admin.chapters.events.feedback.show', [$event, $feedback])
            ->with('success', 'Response added successfully.');
    }

    public function export(ChapterEvent $event)
    {
        $feedback = $event->feedback()
            ->with('user')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'user' => $item->is_anonymous ? 'Anonymous' : $item->user->name,
                    'rating' => $item->rating,
                    'content' => $item->content,
                    'categories' => $item->categories_list,
                    'suggestions' => $item->suggestions,
                    'would_recommend' => $item->would_recommend ? 'Yes' : 'No',
                    'submitted_at' => $item->submitted_at->format('Y-m-d H:i:s'),
                    'responses' => $item->responses->count()
                ];
            });

        return response()->json($feedback);
    }
} 