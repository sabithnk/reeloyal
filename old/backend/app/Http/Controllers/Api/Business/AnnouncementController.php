<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\AnnouncementService;
use App\Models\Conversation;
use App\Models\Business;
use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Http\Requests\CreateAnnouncementRequest;
use App\Http\Requests\SendMessageRequest;

class AnnouncementController extends Controller
{
    protected $announcementService;

    public function __construct(AnnouncementService $announcementService)
    {
        $this->announcementService = $announcementService;
    }

    /**
     * Get user's active announcements
     */
    public function getActiveAnnouncements(Request $request): JsonResponse
    {
        $announcements = $this->announcementService->getUserActiveAnnouncements($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($announcements)
        ]);
    }

    /**
     * Get user's pinned announcements
     */
    public function getPinnedAnnouncements(Request $request): JsonResponse
    {
        $announcements = $this->announcementService->getUserPinnedAnnouncements($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($announcements)
        ]);
    }

    /**
     * Create a business-wide announcement
     */
    public function createBusinessAnnouncement(CreateAnnouncementRequest $request, Business $business): JsonResponse
    {
        $announcement = $this->announcementService->createBusinessAnnouncement(
            $business,
            array_merge($request->validated(), [
                'created_by_user_id' => $request->user()->id
            ])
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Announcement created successfully',
            'data' => new ConversationResource($announcement)
        ], 201);
    }

    /**
     * Create a chapter announcement
     */
    public function createChapterAnnouncement(CreateAnnouncementRequest $request, Chapter $chapter): JsonResponse
    {
        $announcement = $this->announcementService->createChapterAnnouncement(
            $chapter,
            array_merge($request->validated(), [
                'created_by_user_id' => $request->user()->id
            ])
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Announcement created successfully',
            'data' => new ConversationResource($announcement)
        ], 201);
    }

    /**
     * Get announcement messages
     */
    public function getMessages(Request $request, Conversation $announcement): JsonResponse
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid announcement'
            ], 400);
        }

        $messages = $announcement->messages()
            ->with(['user', 'readReceipts'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'status' => 'success',
            'data' => MessageResource::collection($messages)
        ]);
    }

    /**
     * Send a message in announcement
     */
    public function sendMessage(SendMessageRequest $request, Conversation $announcement): JsonResponse
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid announcement'
            ], 400);
        }

        // Only announcement creator can send messages
        if ($announcement->created_by_user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only announcement creator can send messages'
            ], 403);
        }

        $message = $announcement->messages()->create([
            'user_id' => $request->user()->id,
            'content' => $request->input('content'),
            'type' => $request->input('type', 'text'),
            'metadata' => $request->input('metadata')
        ]);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Message sent successfully',
            'data' => new MessageResource($message)
        ], 201);
    }

    /**
     * Pin/Unpin an announcement
     */
    public function togglePin(Request $request, Conversation $announcement): JsonResponse
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid announcement'
            ], 400);
        }

        // Only announcement creator can pin/unpin
        if ($announcement->created_by_user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only announcement creator can pin/unpin'
            ], 403);
        }

        $this->announcementService->togglePinAnnouncement(
            $announcement,
            $request->input('pin', true)
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Announcement ' . ($request->input('pin') ? 'pinned' : 'unpinned') . ' successfully'
        ]);
    }

    /**
     * Set announcement expiration
     */
    public function setExpiration(Request $request, Conversation $announcement): JsonResponse
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid announcement'
            ], 400);
        }

        // Only announcement creator can set expiration
        if ($announcement->created_by_user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only announcement creator can set expiration'
            ], 403);
        }

        $this->announcementService->setAnnouncementExpiration(
            $announcement,
            $request->input('expires_at')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Announcement expiration set successfully'
        ]);
    }

    /**
     * Get announcement statistics
     */
    public function getStatistics(Request $request, Conversation $announcement): JsonResponse
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid announcement'
            ], 400);
        }

        // Only announcement creator can view statistics
        if ($announcement->created_by_user_id !== $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only announcement creator can view statistics'
            ], 403);
        }

        $statistics = $this->announcementService->getAnnouncementStatistics($announcement);
        
        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }
} 