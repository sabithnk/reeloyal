<?php

namespace App\WebSocket;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ChapterEvent;
use App\Models\ChapterDocument;
use App\Models\ChapterAnnouncement;
use App\Models\ChapterGroupChat;

class ChapterAnalyticsHandler implements MessageComponentInterface
{
    protected $clients;
    protected $chapterSubscriptions;

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;
        $this->chapterSubscriptions = [];
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);

        if (isset($data['action']) && $data['action'] === 'subscribe') {
            $this->handleSubscription($from, $data);
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);
        $this->removeSubscriptions($conn);
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }

    protected function handleSubscription($conn, $data)
    {
        if (isset($data['chapter_id'])) {
            $chapterId = $data['chapter_id'];
            if (!isset($this->chapterSubscriptions[$chapterId])) {
                $this->chapterSubscriptions[$chapterId] = new \SplObjectStorage;
            }
            $this->chapterSubscriptions[$chapterId]->attach($conn);
            $this->sendInitialData($conn, $chapterId);
        }
    }

    protected function removeSubscriptions($conn)
    {
        foreach ($this->chapterSubscriptions as $chapterId => $clients) {
            if ($clients->contains($conn)) {
                $clients->detach($conn);
            }
        }
    }

    protected function sendInitialData($conn, $chapterId)
    {
        $chapter = Chapter::find($chapterId);
        if (!$chapter) {
            return;
        }

        $data = [
            'type' => 'initial_data',
            'data' => [
                'member_activity' => $this->getMemberActivity($chapter),
                'event_data' => $this->getEventData($chapter),
                'document_usage' => $this->getDocumentUsage($chapter),
                'chat_activity' => $this->getChatActivity($chapter)
            ]
        ];

        $conn->send(json_encode($data));
    }

    protected function getMemberActivity($chapter)
    {
        $activeMembers = ChapterMember::where('chapter_id', $chapter->id)
            ->where('last_active_at', '>=', now()->subDay())
            ->count();

        $responseRates = [
            'events' => $this->calculateResponseRate($chapter, 'events'),
            'announcements' => $this->calculateResponseRate($chapter, 'announcements'),
            'documents' => $this->calculateResponseRate($chapter, 'documents')
        ];

        return [
            'active_members' => $activeMembers,
            'response_rates' => $responseRates
        ];
    }

    protected function getEventData($chapter)
    {
        $currentEvents = ChapterEvent::where('chapter_id', $chapter->id)
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->with('attendees')
            ->get();

        $attendanceRates = $currentEvents->map(function ($event) {
            return [
                'event_id' => $event->id,
                'attendance_rate' => ($event->attendees->count() / $event->max_participants) * 100
            ];
        });

        return [
            'current_events' => $currentEvents,
            'attendance_rates' => $attendanceRates
        ];
    }

    protected function getDocumentUsage($chapter)
    {
        $recentDocuments = ChapterDocument::where('chapter_id', $chapter->id)
            ->where('created_at', '>=', now()->subDay())
            ->with('views', 'downloads')
            ->get();

        $usageStats = $recentDocuments->map(function ($document) {
            return [
                'document_id' => $document->id,
                'views' => $document->views->count(),
                'downloads' => $document->downloads->count()
            ];
        });

        return [
            'recent_documents' => $recentDocuments,
            'usage_stats' => $usageStats
        ];
    }

    protected function getChatActivity($chapter)
    {
        $activeChats = ChapterGroupChat::where('chapter_id', $chapter->id)
            ->where('is_active', true)
            ->with(['messages' => function ($query) {
                $query->where('created_at', '>=', now()->subDay());
            }])
            ->get();

        $chatActivity = $activeChats->map(function ($chat) {
            return [
                'chat_id' => $chat->id,
                'message_count' => $chat->messages->count(),
                'active_participants' => $chat->messages->pluck('user_id')->unique()->count()
            ];
        });

        return [
            'active_chats' => $activeChats,
            'chat_activity' => $chatActivity
        ];
    }

    protected function calculateResponseRate($chapter, $type)
    {
        $totalMembers = $chapter->members()->count();
        if ($totalMembers === 0) {
            return 0;
        }

        switch ($type) {
            case 'events':
                $respondedMembers = $chapter->events()
                    ->where('start_time', '>=', now()->subDay())
                    ->with('attendees')
                    ->get()
                    ->pluck('attendees')
                    ->flatten()
                    ->pluck('user_id')
                    ->unique()
                    ->count();
                break;

            case 'announcements':
                $respondedMembers = $chapter->announcements()
                    ->where('created_at', '>=', now()->subDay())
                    ->with('views')
                    ->get()
                    ->pluck('views')
                    ->flatten()
                    ->pluck('user_id')
                    ->unique()
                    ->count();
                break;

            case 'documents':
                $respondedMembers = $chapter->documents()
                    ->where('created_at', '>=', now()->subDay())
                    ->with(['views', 'downloads'])
                    ->get()
                    ->pluck(['views', 'downloads'])
                    ->flatten()
                    ->pluck('user_id')
                    ->unique()
                    ->count();
                break;

            default:
                return 0;
        }

        return ($respondedMembers / $totalMembers) * 100;
    }

    public function broadcastUpdate($chapterId, $type, $data)
    {
        if (isset($this->chapterSubscriptions[$chapterId])) {
            $message = json_encode([
                'type' => $type,
                'data' => $data
            ]);

            foreach ($this->chapterSubscriptions[$chapterId] as $client) {
                $client->send($message);
            }
        }
    }
} 