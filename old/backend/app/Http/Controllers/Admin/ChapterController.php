<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ChapterEvent;
use App\Models\ChapterAnnouncement;
use App\Models\ChapterDocument;
use App\Models\ChapterGroupChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\ChapterService;

class ChapterController extends Controller
{
    protected $chapterService;

    public function __construct(ChapterService $chapterService)
    {
        $this->chapterService = $chapterService;
    }

    public function index()
    {
        $chapters = Chapter::withCount(['members' => function ($query) {
                $query->where('status', 'active');
            }])
            ->with(['members' => function ($query) {
                $query->where('status', 'active')
                    ->with('role');
            }])
            ->latest()
            ->paginate(10);

        $stats = [
            'total_chapters' => Chapter::count(),
            'active_chapters' => Chapter::where('status', 'active')->count(),
            'total_members' => ChapterMember::where('status', 'active')->count(),
            'upcoming_events' => ChapterEvent::where('start_time', '>=', now())
                ->where('status', 'scheduled')
                ->count()
        ];

        return view('admin.chapters.index', compact('chapters', 'stats'));
    }

    public function create()
    {
        $roles = ChapterRole::all();
        return view('admin.chapters.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:chapters',
            'description' => 'nullable|string',
            'meeting_day' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'meeting_time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'settings' => 'nullable|array'
        ]);

        DB::beginTransaction();
        try {
            $chapter = Chapter::create($validated);

            // Create default group chat
            $chapter->groupChats()->create([
                'name' => 'General',
                'type' => 'general',
                'is_mandatory' => true
            ]);

            // Create default roles if none exist
            if (ChapterRole::count() === 0) {
                $this->createDefaultRoles($chapter);
            }

            DB::commit();
            return redirect()->route('admin.chapters.show', $chapter)
                ->with('success', 'Chapter created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create chapter: ' . $e->getMessage());
        }
    }

    public function show(Chapter $chapter)
    {
        $chapter->load(['business', 'leader', 'members', 'events', 'documents', 'announcements']);
        return view('admin.chapters.show', compact('chapter'));
    }

    public function edit(Chapter $chapter)
    {
        $chapter->load(['business', 'leader', 'members']);
        return view('admin.chapters.edit', compact('chapter'));
    }

    public function update(Request $request, Chapter $chapter)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('chapters')->ignore($chapter)],
            'description' => 'nullable|string',
            'meeting_day' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'meeting_time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'status' => 'required|string|in:pending,active,archived',
            'settings' => 'nullable|array'
        ]);

        $chapter->update($validated);

        return redirect()->route('admin.chapters.show', $chapter)
            ->with('success', 'Chapter updated successfully.');
    }

    public function destroy(Chapter $chapter)
    {
        if ($chapter->status === 'active') {
            return back()->with('error', 'Cannot delete active chapters. Please archive them first.');
        }

        DB::beginTransaction();
        try {
            // Delete associated files
            foreach ($chapter->documents as $document) {
                Storage::delete($document->file_path);
            }

            $chapter->delete();
            DB::commit();

            return redirect()->route('admin.chapters.index')
                ->with('success', 'Chapter deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete chapter: ' . $e->getMessage());
        }
    }

    public function archive(Chapter $chapter)
    {
        $chapter->update(['status' => 'archived']);
        return back()->with('success', 'Chapter archived successfully.');
    }

    public function restore(Chapter $chapter)
    {
        $chapter->update(['status' => 'active']);
        return back()->with('success', 'Chapter restored successfully.');
    }

    public function members(Chapter $chapter)
    {
        $members = $chapter->members()
            ->with(['user', 'role'])
            ->latest()
            ->paginate(20);

        return view('admin.chapters.members', compact('chapter', 'members'));
    }

    public function events(Chapter $chapter)
    {
        $events = $chapter->events()
            ->with(['presenter'])
            ->latest()
            ->paginate(20);

        return view('admin.chapters.events', compact('chapter', 'events'));
    }

    public function announcements(Chapter $chapter)
    {
        $announcements = $chapter->announcements()
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.announcements', compact('chapter', 'announcements'));
    }

    public function documents(Chapter $chapter)
    {
        $documents = $chapter->documents()
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.documents', compact('chapter', 'documents'));
    }

    public function groupChats(Chapter $chapter)
    {
        $chats = $chapter->groupChats()
            ->withCount('participants')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.group-chats', compact('chapter', 'chats'));
    }

    protected function createDefaultRoles(Chapter $chapter)
    {
        $roles = [
            [
                'name' => 'President',
                'description' => 'Chapter President',
                'is_leadership' => true,
                'term_length_months' => 12,
                'permissions' => ['manage_chapter', 'manage_members', 'manage_events', 'manage_announcements']
            ],
            [
                'name' => 'Vice President',
                'description' => 'Chapter Vice President',
                'is_leadership' => true,
                'term_length_months' => 12,
                'permissions' => ['manage_members', 'manage_events', 'manage_announcements']
            ],
            [
                'name' => 'Secretary',
                'description' => 'Chapter Secretary',
                'is_leadership' => true,
                'term_length_months' => 12,
                'permissions' => ['manage_events', 'manage_announcements']
            ],
            [
                'name' => 'Treasurer',
                'description' => 'Chapter Treasurer',
                'is_leadership' => true,
                'term_length_months' => 12,
                'permissions' => ['manage_finances']
            ],
            [
                'name' => 'Member',
                'description' => 'Regular Chapter Member',
                'is_leadership' => false,
                'permissions' => ['view_chapter', 'participate_events']
            ]
        ];

        foreach ($roles as $role) {
            ChapterRole::create($role);
        }
    }
} 