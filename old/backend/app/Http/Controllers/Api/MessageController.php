<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Chapter;
use App\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    protected $messageService;

    public function __construct(MessageService $messageService)
    {
        $this->messageService = $messageService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['type', 'priority', 'status', 'search']);
        $messages = $this->messageService->getInbox(auth()->user(), $filters);

        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }

    public function sent(Request $request)
    {
        $filters = $request->only(['type', 'priority', 'status', 'search']);
        $messages = $this->messageService->getSent(auth()->user(), $filters);

        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }

    public function drafts()
    {
        $messages = $this->messageService->getDrafts(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'recipient_id' => 'required_if:type,direct|exists:users,id',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:direct,announcement,notification,system',
            'priority' => 'required|in:high,medium,low',
            'status' => 'required|in:draft,sent,delivered,read'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $message = $this->messageService->create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Message created successfully',
            'data' => $message
        ], 201);
    }

    public function show(Message $message)
    {
        if (!$message->isRead() && $message->recipient_id === auth()->id()) {
            $this->messageService->markAsRead($message);
        }

        return response()->json([
            'status' => 'success',
            'data' => $message->load(['sender', 'recipient', 'chapter'])
        ]);
    }

    public function update(Request $request, Message $message)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'type' => 'sometimes|required|in:direct,announcement,notification,system',
            'priority' => 'sometimes|required|in:high,medium,low',
            'status' => 'sometimes|required|in:draft,sent,delivered,read'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $message = $this->messageService->update($message, $request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Message updated successfully',
            'data' => $message
        ]);
    }

    public function destroy(Message $message)
    {
        $this->messageService->delete($message);

        return response()->json([
            'status' => 'success',
            'message' => 'Message deleted successfully'
        ]);
    }

    public function markAsRead(Message $message)
    {
        $this->messageService->markAsRead($message);

        return response()->json([
            'status' => 'success',
            'message' => 'Message marked as read'
        ]);
    }

    public function markAsUnread(Message $message)
    {
        $this->messageService->markAsUnread($message);

        return response()->json([
            'status' => 'success',
            'message' => 'Message marked as unread'
        ]);
    }

    public function sendAnnouncement(Request $request, Chapter $chapter)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'priority' => 'required|in:high,medium,low'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $message = $this->messageService->sendAnnouncement($chapter, $request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Announcement sent successfully',
            'data' => $message
        ], 201);
    }

    public function getThread(Message $message)
    {
        $thread = $this->messageService->getMessageThread($message);

        return response()->json([
            'status' => 'success',
            'data' => $thread
        ]);
    }

    public function reply(Request $request, Message $message)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $reply = $this->messageService->reply($message, $request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Reply sent successfully',
            'data' => $reply
        ], 201);
    }

    public function unreadCount()
    {
        $count = $this->messageService->getUnreadCount(auth()->user());

        return response()->json([
            'status' => 'success',
            'data' => [
                'count' => $count
            ]
        ]);
    }
} 