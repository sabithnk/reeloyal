<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterGroupChat;
use App\Models\ChapterGroupChatMessage;
use App\Models\ChapterGroupChatParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChapterGroupChatController extends Controller
{
    public function index(Chapter $chapter)
    {
        $chats = $chapter->groupChats()
            ->withCount('participants')
            ->latest()
            ->paginate(20);

        $stats = [
            'total_chats' => $chats->total(),
            'mandatory_chats' => $chapter->groupChats()->where('is_mandatory', true)->count(),
            'topic_chats' => $chapter->groupChats()->where('type', 'topic')->count(),
            'total_participants' => ChapterGroupChatParticipant::whereIn('chat_id', $chapter->groupChats->pluck('id'))->count()
        ];

        return view('admin.chapters.group-chats.index', compact('chapter', 'chats', 'stats'));
    }

    public function create(Chapter $chapter)
    {
        return view('admin.chapters.group-chats.create', compact('chapter'));
    }

    public function store(Request $request, Chapter $chapter)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:general,topic,leadership',
            'is_mandatory' => 'boolean',
            'settings' => 'nullable|array'
        ]);

        DB::beginTransaction();
        try {
            $chat = $chapter->groupChats()->create($validated);

            // Add all active members to mandatory chats
            if ($chat->isMandatory()) {
                $chapter->members()
                    ->where('status', 'active')
                    ->each(function ($member) use ($chat) {
                        $chat->participants()->create([
                            'user_id' => $member->user_id,
                            'status' => 'active'
                        ]);
                    });
            }

            DB::commit();
            return redirect()->route('admin.chapters.group-chats.show', [$chapter, $chat])
                ->with('success', 'Group chat created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create group chat: ' . $e->getMessage());
        }
    }

    public function show(Chapter $chapter, ChapterGroupChat $chat)
    {
        $chat->load(['participants.user', 'messages.user']);
        
        $messages = $chat->messages()
            ->with('user')
            ->latest()
            ->paginate(50);

        $participants = $chat->participants()
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.group-chats.show', compact('chapter', 'chat', 'messages', 'participants'));
    }

    public function edit(Chapter $chapter, ChapterGroupChat $chat)
    {
        if ($chat->isMandatory()) {
            return back()->with('error', 'Cannot edit mandatory chats.');
        }

        return view('admin.chapters.group-chats.edit', compact('chapter', 'chat'));
    }

    public function update(Request $request, Chapter $chapter, ChapterGroupChat $chat)
    {
        if ($chat->isMandatory()) {
            return back()->with('error', 'Cannot edit mandatory chats.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:general,topic,leadership',
            'settings' => 'nullable|array'
        ]);

        $chat->update($validated);
        return redirect()->route('admin.chapters.group-chats.show', [$chapter, $chat])
            ->with('success', 'Group chat updated successfully.');
    }

    public function destroy(Chapter $chapter, ChapterGroupChat $chat)
    {
        if ($chat->isMandatory()) {
            return back()->with('error', 'Cannot delete mandatory chats.');
        }

        $chat->delete();
        return redirect()->route('admin.chapters.group-chats.index', $chapter)
            ->with('success', 'Group chat deleted successfully.');
    }

    public function participants(Chapter $chapter, ChapterGroupChat $chat)
    {
        $participants = $chat->participants()
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.group-chats.participants', compact('chapter', 'chat', 'participants'));
    }

    public function addParticipant(Request $request, Chapter $chapter, ChapterGroupChat $chat)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($chat) {
                    if ($chat->participants()->where('user_id', $value)->exists()) {
                        $fail('User is already a participant in this chat.');
                    }
                }
            ]
        ]);

        $chat->participants()->create([
            'user_id' => $validated['user_id'],
            'status' => 'active'
        ]);

        return back()->with('success', 'Participant added successfully.');
    }

    public function removeParticipant(Chapter $chapter, ChapterGroupChat $chat, ChapterGroupChatParticipant $participant)
    {
        if ($chat->isMandatory()) {
            return back()->with('error', 'Cannot remove participants from mandatory chats.');
        }

        $participant->delete();
        return back()->with('success', 'Participant removed successfully.');
    }

    public function messages(Chapter $chapter, ChapterGroupChat $chat)
    {
        $messages = $chat->messages()
            ->with('user')
            ->latest()
            ->paginate(50);

        return view('admin.chapters.group-chats.messages', compact('chapter', 'chat', 'messages'));
    }

    public function deleteMessage(Chapter $chapter, ChapterGroupChat $chat, ChapterGroupChatMessage $message)
    {
        if ($message->user_id !== auth()->id() && !$chapter->canManage(auth()->user())) {
            return back()->with('error', 'You are not authorized to delete this message.');
        }

        $message->delete();
        return back()->with('success', 'Message deleted successfully.');
    }

    public function makeMandatory(Chapter $chapter, ChapterGroupChat $chat)
    {
        if ($chat->isMandatory()) {
            return back()->with('error', 'Chat is already mandatory.');
        }

        DB::beginTransaction();
        try {
            $chat->update(['is_mandatory' => true]);

            // Add all active members
            $chapter->members()
                ->where('status', 'active')
                ->each(function ($member) use ($chat) {
                    $chat->participants()->firstOrCreate([
                        'user_id' => $member->user_id
                    ], [
                        'status' => 'active'
                    ]);
                });

            DB::commit();
            return back()->with('success', 'Chat made mandatory successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to make chat mandatory: ' . $e->getMessage());
        }
    }

    public function makeOptional(Chapter $chapter, ChapterGroupChat $chat)
    {
        if (!$chat->isMandatory()) {
            return back()->with('error', 'Chat is already optional.');
        }

        $chat->update(['is_mandatory' => false]);
        return back()->with('success', 'Chat made optional successfully.');
    }
} 