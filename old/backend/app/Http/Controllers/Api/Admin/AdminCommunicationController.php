<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommunicationService;
use App\Services\ChatService;
use App\Services\AnnouncementService;
use App\Services\FeedbackService;
use App\Services\MessageModerationService;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Business;
use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Http\Requests\CreateAnnouncementRequest;
use App\Http\Requests\SendMessageRequest;
use App\Http\Requests\ReviewMessageRequest;

class AdminCommunicationController extends Controller
{
    protected $communicationService;
    protected $chatService;
    protected $announcementService;
    protected $feedbackService;
    protected $messageModerationService;

    public function __construct(
        CommunicationService $communicationService,
        ChatService $chatService,
        AnnouncementService $announcementService,
        FeedbackService $feedbackService,
        MessageModerationService $messageModerationService
    ) {
        $this->communicationService = $communicationService;
        $this->chatService = $chatService;
        $this->announcementService = $announcementService;
        $this->feedbackService = $feedbackService;
        $this->messageModerationService = $messageModerationService;
    }

    /**
     * Get all conversations
     */
    public function getAllConversations(Request $request): JsonResponse
    {
        $query = Conversation::query();

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->has('business_id')) {
            $query->whereHas('participants.user.businesses', function ($q) use ($request) {
                $q->where('businesses.id', $request->input('business_id'));
            });
        }

        if ($request->has('chapter_id')) {
            $query->where('chapter_id', $request->input('chapter_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $conversations = $query->with(['participants.user', 'lastMessage'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($conversations),
            'meta' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'per_page' => $conversations->perPage(),
                'total' => $conversations->total()
            ]
        ]);
    }

    /**
     * Get conversation details
     */
    public function getConversationDetails(Conversation $conversation): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => new ConversationResource($conversation->load(['participants.user', 'messages.user']))
        ]);
    }

    /**
     * Get flagged messages
     */
    public function getFlaggedMessages(Request $request): JsonResponse
    {
        $messages = Message::where('metadata->moderation_status', 'flagged')
            ->with(['user', 'conversation'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));
        
        return response()->json([
            'status' => 'success',
            'data' => MessageResource::collection($messages),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total()
            ]
        ]);
    }

    /**
     * Review flagged message
     */
    public function reviewFlaggedMessage(ReviewMessageRequest $request, Message $message): JsonResponse
    {
        $this->messageModerationService->reviewFlaggedMessage(
            $message,
            $request->input('action'),
            $request->input('reason')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Message reviewed successfully'
        ]);
    }

    /**
     * Create business-wide announcement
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
     * Get business feedback
     */
    public function getBusinessFeedback(Request $request, Business $business): JsonResponse
    {
        $feedback = $this->feedbackService->getBusinessFeedback($business, $request->all());
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($feedback)
        ]);
    }

    /**
     * Update feedback status
     */
    public function updateFeedbackStatus(Request $request, Conversation $feedback): JsonResponse
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid feedback'
            ], 400);
        }

        $this->feedbackService->updateFeedbackStatus(
            $feedback,
            $request->input('status')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Feedback status updated successfully'
        ]);
    }

    /**
     * Update feedback priority
     */
    public function updateFeedbackPriority(Request $request, Conversation $feedback): JsonResponse
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid feedback'
            ], 400);
        }

        $this->feedbackService->updateFeedbackPriority(
            $feedback,
            $request->input('priority')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Feedback priority updated successfully'
        ]);
    }

    /**
     * Get communication statistics
     */
    public function getStatistics(Request $request, Business $business): JsonResponse
    {
        $statistics = [
            'chats' => $this->chatService->getChatStatistics($business),
            'announcements' => $this->announcementService->getAnnouncementStatistics($business),
            'feedback' => $this->feedbackService->getFeedbackStatistics($business)
        ];
        
        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }

    /**
     * Clean up expired announcements
     */
    public function cleanupExpiredAnnouncements(): JsonResponse
    {
        $this->announcementService->cleanupExpiredAnnouncements();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Expired announcements cleaned up successfully'
        ]);
    }
} 