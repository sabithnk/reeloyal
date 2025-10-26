<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ChapterEvent;

class EventAccess
{
    public function handle(Request $request, Closure $next)
    {
        $event = $request->route('event');

        if (!$event instanceof ChapterEvent) {
            $event = ChapterEvent::findOrFail($event);
        }

        // Check if user is authorized to access the event
        if (!$this->canAccessEvent($request->user(), $event)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized access to event.'], 403);
            }
            return redirect()->route('admin.chapters.events.index')
                ->with('error', 'You do not have permission to access this event.');
        }

        return $next($request);
    }

    private function canAccessEvent($user, ChapterEvent $event)
    {
        // Super admin can access all events
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Chapter admin can access events in their chapter
        if ($user->isChapterAdmin() && $user->chapters->contains($event->chapter_id)) {
            return true;
        }

        // Event organizer can access their events
        if ($event->organizer_id === $user->id) {
            return true;
        }

        // Event staff can access their assigned events
        if ($event->staff->contains($user->id)) {
            return true;
        }

        // Check if event is public and user is authenticated
        if ($event->is_public && $user) {
            return true;
        }

        return false;
    }
} 