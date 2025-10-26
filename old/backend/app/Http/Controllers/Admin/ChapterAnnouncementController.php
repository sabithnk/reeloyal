<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterAnnouncement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChapterAnnouncementController extends Controller
{
    public function index(Chapter $chapter)
    {
        $announcements = $chapter->announcements()
            ->with('user')
            ->latest()
            ->paginate(20);

        $stats = [
            'total_announcements' => $announcements->total(),
            'published_announcements' => $chapter->announcements()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->count(),
            'pinned_announcements' => $chapter->announcements()
                ->where('is_pinned', true)
                ->count()
        ];

        return view('admin.chapters.announcements.index', compact('chapter', 'announcements', 'stats'));
    }

    public function create(Chapter $chapter)
    {
        return view('admin.chapters.announcements.create', compact('chapter'));
    }

    public function store(Request $request, Chapter $chapter)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|string|in:general,leadership,new_members',
            'is_pinned' => 'boolean',
            'published_at' => 'nullable|date'
        ]);

        DB::beginTransaction();
        try {
            $announcement = $chapter->announcements()->create([
                ...$validated,
                'user_id' => auth()->id()
            ]);

            if ($announcement->isPublished()) {
                // Notify members based on announcement type
                $query = $chapter->members()->where('status', 'active');
                
                if ($announcement->isLeadershipOnly()) {
                    $query->whereHas('role', function ($q) {
                        $q->where('is_leadership', true);
                    });
                }

                $query->each(function ($member) use ($announcement) {
                    $member->user->notify(new NewChapterAnnouncementNotification($announcement));
                });
            }

            DB::commit();
            return redirect()->route('admin.chapters.announcements.show', [$chapter, $announcement])
                ->with('success', 'Announcement created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create announcement: ' . $e->getMessage());
        }
    }

    public function show(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        $announcement->load('user');
        return view('admin.chapters.announcements.show', compact('chapter', 'announcement'));
    }

    public function edit(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        if ($announcement->isPinned()) {
            return back()->with('error', 'Cannot edit pinned announcements.');
        }

        return view('admin.chapters.announcements.edit', compact('chapter', 'announcement'));
    }

    public function update(Request $request, Chapter $chapter, ChapterAnnouncement $announcement)
    {
        if ($announcement->isPinned()) {
            return back()->with('error', 'Cannot edit pinned announcements.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|string|in:general,leadership,new_members',
            'is_pinned' => 'boolean',
            'published_at' => 'nullable|date'
        ]);

        $wasPublished = $announcement->isPublished();
        $announcement->update($validated);

        if (!$wasPublished && $announcement->isPublished()) {
            // Notify members of new publication
            $query = $chapter->members()->where('status', 'active');
            
            if ($announcement->isLeadershipOnly()) {
                $query->whereHas('role', function ($q) {
                    $q->where('is_leadership', true);
                });
            }

            $query->each(function ($member) use ($announcement) {
                $member->user->notify(new NewChapterAnnouncementNotification($announcement));
            });
        }

        return redirect()->route('admin.chapters.announcements.show', [$chapter, $announcement])
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        if ($announcement->isPinned()) {
            return back()->with('error', 'Cannot delete pinned announcements.');
        }

        $announcement->delete();
        return redirect()->route('admin.chapters.announcements.index', $chapter)
            ->with('success', 'Announcement deleted successfully.');
    }

    public function pin(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        $announcement->update(['is_pinned' => true]);
        return back()->with('success', 'Announcement pinned successfully.');
    }

    public function unpin(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        $announcement->update(['is_pinned' => false]);
        return back()->with('success', 'Announcement unpinned successfully.');
    }

    public function publish(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        if ($announcement->isPublished()) {
            return back()->with('error', 'Announcement is already published.');
        }

        $announcement->publish();
        return back()->with('success', 'Announcement published successfully.');
    }

    public function unpublish(Chapter $chapter, ChapterAnnouncement $announcement)
    {
        if (!$announcement->isPublished()) {
            return back()->with('error', 'Announcement is not published.');
        }

        $announcement->unpublish();
        return back()->with('success', 'Announcement unpublished successfully.');
    }
} 