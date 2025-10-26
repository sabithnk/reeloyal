<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AnnouncementController extends Controller
{
    protected $announcementService;

    public function __construct(AnnouncementService $announcementService)
    {
        $this->announcementService = $announcementService;
    }

    public function index(Request $request)
    {
        $query = Announcement::query();

        // Apply filters
        if ($request->has('search')) {
            $query->search($request->get('search'));
        }

        if ($request->has('chapter_id')) {
            $query->byChapter($request->get('chapter_id'));
        }

        if ($request->has('type')) {
            $query->byType($request->get('type'));
        }

        if ($request->has('priority')) {
            $query->byPriority($request->get('priority'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        if ($request->has('is_public')) {
            $query->where('is_public', $request->get('is_public'));
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $announcements = $query->with(['chapter', 'creator', 'updater'])->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|string|in:general,event,meeting,important,update',
            'priority' => 'required|string|in:high,medium,low',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
            'is_public' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $announcement = $this->announcementService->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Announcement created successfully',
            'data' => $announcement
        ], 201);
    }

    public function show(Announcement $announcement)
    {
        return response()->json([
            'success' => true,
            'data' => $announcement->load(['chapter', 'creator', 'updater'])
        ]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'type' => 'sometimes|required|string|in:general,event,meeting,important,update',
            'priority' => 'sometimes|required|string|in:high,medium,low',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
            'is_public' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $announcement = $this->announcementService->update($announcement, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Announcement updated successfully',
            'data' => $announcement
        ]);
    }

    public function destroy(Announcement $announcement)
    {
        $this->announcementService->delete($announcement);

        return response()->json([
            'success' => true,
            'message' => 'Announcement deleted successfully'
        ]);
    }

    public function activate(Announcement $announcement)
    {
        $announcement = $this->announcementService->activate($announcement);

        return response()->json([
            'success' => true,
            'message' => 'Announcement activated successfully',
            'data' => $announcement
        ]);
    }

    public function deactivate(Announcement $announcement)
    {
        $announcement = $this->announcementService->deactivate($announcement);

        return response()->json([
            'success' => true,
            'message' => 'Announcement deactivated successfully',
            'data' => $announcement
        ]);
    }

    public function getActiveAnnouncements()
    {
        $announcements = $this->announcementService->getActiveAnnouncements();

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function getAnnouncementsByChapter($chapterId)
    {
        $announcements = $this->announcementService->getAnnouncementsByChapter($chapterId);

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function getPublicAnnouncements()
    {
        $announcements = $this->announcementService->getPublicAnnouncements();

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function getAnnouncementsByType($type)
    {
        $announcements = $this->announcementService->getAnnouncementsByType($type);

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function getAnnouncementsByPriority($priority)
    {
        $announcements = $this->announcementService->getAnnouncementsByPriority($priority);

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $announcements = $this->announcementService->searchAnnouncements($request->get('query'));

        return response()->json([
            'success' => true,
            'data' => $announcements
        ]);
    }
} 