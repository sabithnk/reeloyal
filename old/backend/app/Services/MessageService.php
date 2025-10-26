<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use App\Models\Chapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewMessageNotification;

class MessageService extends BaseService
{
    public function create(array $data)
    {
        $data['uuid'] = (string) \Illuminate\Support\Str::uuid();
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $message = Message::create($data);

        if ($message->type === 'direct' && $message->recipient_id) {
            $this->sendNotification($message);
        }

        return $message;
    }

    public function update(Message $message, array $data)
    {
        $data['updated_by'] = auth()->id();
        $message->update($data);

        return $message;
    }

    public function delete(Message $message)
    {
        return $message->delete();
    }

    public function markAsRead(Message $message)
    {
        return $message->markAsRead();
    }

    public function markAsUnread(Message $message)
    {
        return $message->markAsUnread();
    }

    public function getInbox(User $user, $filters = [])
    {
        $query = Message::where('recipient_id', $user->id)
            ->orWhere(function ($q) use ($user) {
                $q->where('type', 'announcement')
                  ->where('chapter_id', $user->chapter_id);
            });

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->with(['sender', 'chapter'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    public function getSent(User $user, $filters = [])
    {
        $query = Message::where('sender_id', $user->id);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->with(['recipient', 'chapter'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    public function getDrafts(User $user)
    {
        return Message::where('sender_id', $user->id)
            ->where('status', 'draft')
            ->with(['recipient', 'chapter'])
            ->orderBy('updated_at', 'desc')
            ->paginate(20);
    }

    public function getUnreadCount(User $user)
    {
        return Message::where('recipient_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function sendAnnouncement(Chapter $chapter, array $data)
    {
        $data['type'] = 'announcement';
        $data['chapter_id'] = $chapter->id;
        $data['sender_id'] = auth()->id();
        $data['status'] = 'sent';

        $message = $this->create($data);

        // Notify all chapter members
        $chapter->members->each(function ($member) use ($message) {
            $this->sendNotification($message, $member);
        });

        return $message;
    }

    public function sendNotification(Message $message, User $recipient = null)
    {
        $recipient = $recipient ?? $message->recipient;

        if ($recipient && $recipient->email) {
            Mail::to($recipient->email)
                ->queue(new NewMessageNotification($message));
        }
    }

    public function getMessageThread(Message $message)
    {
        return Message::where('parent_id', $message->parent_id ?? $message->id)
            ->orWhere('id', $message->parent_id ?? $message->id)
            ->with(['sender', 'recipient'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function reply(Message $message, array $data)
    {
        $data['parent_id'] = $message->parent_id ?? $message->id;
        $data['chapter_id'] = $message->chapter_id;
        $data['sender_id'] = auth()->id();
        $data['recipient_id'] = $message->sender_id;
        $data['type'] = 'direct';
        $data['status'] = 'sent';

        $reply = $this->create($data);

        $this->sendNotification($reply);

        return $reply;
    }
} 