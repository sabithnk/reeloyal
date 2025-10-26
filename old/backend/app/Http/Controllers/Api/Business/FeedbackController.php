<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\FeedbackService;
use App\Models\Conversation;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Http\Requests\CreateFeedbackRequest;
use App\Http\Requests\SendMessageRequest;

class FeedbackController extends Controller
{
    protected $feedbackService;

    public function __construct(FeedbackService $feedbackService)
    {
        $this->feedbackService = $feedbackService;
    }

    /**
     * Get user's feedback history
     */
    public function getFeedbackHistory(Request $request): JsonResponse
    {
        $feedback = $this->feedbackService->getUserFeedback($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($feedback)
        ]);
    }

    /**
     * Submit new feedback
     */
    public function submitFeedback(CreateFeedbackRequest $request, Business $business): JsonResponse
    {
        $feedback = $this->feedbackService->createFeedbackConversation(
            $request->user(),
            $business,
            $request->validated()
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Feedback submitted successfully',
            'data' => new ConversationResource($feedback)
        ], 201);
    }

    /**
     * Get feedback messages
     */
    public function getMessages(Request $request, Conversation $feedback): JsonResponse
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid feedback'
            ], 400);
        }

        // Check if user is participant
        if (!$feedback->hasParticipant($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this feedback'
            ], 403);
        }

        $messages = $feedback->messages()
            ->with(['user', 'readReceipts'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'status' => 'success',
            'data' => MessageResource::collection($messages)
        ]);
    }

    /**
     * Send a message in feedback
     */
    public function sendMessage(SendMessageRequest $request, Conversation $feedback): JsonResponse
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid feedback'
            ], 400);
        }

        // Check if user is participant
        if (!$feedback->hasParticipant($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this feedback'
            ], 403);
        }

        $message = $feedback->messages()->create([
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
     * Get feedback categories
     */
    public function getCategories(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->feedbackService->getFeedbackCategories()
        ]);
    }

    /**
     * Get feedback priorities
     */
    public function getPriorities(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->feedbackService->getFeedbackPriorities()
        ]);
    }

    /**
     * Get feedback statuses
     */
    public function getStatuses(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->feedbackService->getFeedbackStatuses()
        ]);
    }

    /**
     * Get feedback statistics
     */
    public function getStatistics(Request $request, Business $business): JsonResponse
    {
        $statistics = $this->feedbackService->getFeedbackStatistics($business);
        
        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }
} 