<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\ChatService;
use App\Services\CommunicationService;
use App\Models\Conversation;
use App\Models\User;
use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Http\Requests\CreateChatRequest;
use App\Http\Requests\SendMessageRequest;
use App\Http\Requests\UpdateGroupSettingsRequest;

class ChatController extends Controller
{
    protected $chatService;
    protected $communicationService;

    public function __construct(
        ChatService $chatService,
        CommunicationService $communicationService
    ) {
        $this->chatService = $chatService;
        $this->communicationService = $communicationService;
    }

    /**
     * Get user's active chats
     */
    public function getActiveChats(Request $request): JsonResponse
    {
        $chats = $this->chatService->getUserActiveChats($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($chats)
        ]);
    }

    /**
     * Get user's recent chats
     */
    public function getRecentChats(Request $request): JsonResponse
    {
        $chats = $this->chatService->getUserRecentChats(
            $request->user(),
            $request->input('limit', 10)
        );
        
        return response()->json([
            'status' => 'success',
            'data' => ConversationResource::collection($chats)
        ]);
    }

    /**
     * Create a 1-on-1 chat
     */
    public function createOneOnOneChat(CreateChatRequest $request): JsonResponse
    {
        $chat = $this->chatService->createOneOnOneChat(
            $request->user(),
            User::findOrFail($request->input('user_id'))
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Chat created successfully',
            'data' => new ConversationResource($chat)
        ], 201);
    }

    /**
     * Create a group chat
     */
    public function createGroupChat(CreateChatRequest $request): JsonResponse
    {
        $chat = $this->chatService->createGroupChat([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'created_by_user_id' => $request->user()->id,
            'participants' => $request->input('participants'),
            'settings' => $request->input('settings')
        ]);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Group chat created successfully',
            'data' => new ConversationResource($chat)
        ], 201);
    }

    /**
     * Create a chapter chat
     */
    public function createChapterChat(CreateChatRequest $request, Chapter $chapter): JsonResponse
    {
        $chat = $this->chatService->createChapterChat($chapter, [
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'created_by_user_id' => $request->user()->id,
            'is_mandatory' => $request->input('is_mandatory', false),
            'settings' => $request->input('settings')
        ]);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Chapter chat created successfully',
            'data' => new ConversationResource($chat)
        ], 201);
    }

    /**
     * Get chat messages
     */
    public function getMessages(Request $request, Conversation $conversation): JsonResponse
    {
        if (!$this->chatService->canAccessChat($conversation, $request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this chat'
            ], 403);
        }

        $messages = $this->communicationService->getConversationMessages(
            $conversation,
            $request->all()
        );
        
        return response()->json([
            'status' => 'success',
            'data' => MessageResource::collection($messages)
        ]);
    }

    /**
     * Send a message
     */
    public function sendMessage(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        if (!$this->chatService->canAccessChat($conversation, $request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this chat'
            ], 403);
        }

        $message = $this->communicationService->sendMessage(
            $conversation,
            $request->user(),
            $request->validated()
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Message sent successfully',
            'data' => new MessageResource($message)
        ], 201);
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(Request $request, Conversation $conversation): JsonResponse
    {
        if (!$this->chatService->canAccessChat($conversation, $request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this chat'
            ], 403);
        }

        $this->communicationService->markMessagesAsRead($conversation, $request->user());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Messages marked as read'
        ]);
    }

    /**
     * Get unread message count
     */
    public function getUnreadCount(Request $request): JsonResponse
    {
        $count = $this->communicationService->getUnreadMessageCount($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'unread_count' => $count
            ]
        ]);
    }

    /**
     * Add participants to group chat
     */
    public function addParticipants(Request $request, Conversation $conversation): JsonResponse
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            return response()->json([
                'status' => 'error',
                'message' => 'Can only add participants to group chats'
            ], 400);
        }

        $this->chatService->addParticipants(
            $conversation,
            $request->input('user_ids')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Participants added successfully'
        ]);
    }

    /**
     * Remove participants from group chat
     */
    public function removeParticipants(Request $request, Conversation $conversation): JsonResponse
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            return response()->json([
                'status' => 'error',
                'message' => 'Can only remove participants from group chats'
            ], 400);
        }

        $this->chatService->removeParticipants(
            $conversation,
            $request->input('user_ids')
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Participants removed successfully'
        ]);
    }

    /**
     * Update group chat settings
     */
    public function updateGroupSettings(UpdateGroupSettingsRequest $request, Conversation $conversation): JsonResponse
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            return response()->json([
                'status' => 'error',
                'message' => 'Can only update settings for group chats'
            ], 400);
        }

        $this->chatService->updateGroupSettings(
            $conversation,
            $request->validated()
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Group settings updated successfully'
        ]);
    }

    /**
     * Get chat statistics
     */
    public function getStatistics(Request $request, Conversation $conversation): JsonResponse
    {
        if (!$this->chatService->canAccessChat($conversation, $request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'You do not have access to this chat'
            ], 403);
        }

        $statistics = $this->chatService->getChatStatistics($conversation);
        
        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }
} 