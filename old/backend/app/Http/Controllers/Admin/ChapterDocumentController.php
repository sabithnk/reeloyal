<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChapterDocumentController extends Controller
{
    public function index(Chapter $chapter)
    {
        $documents = $chapter->documents()
            ->with('user')
            ->latest()
            ->paginate(20);

        $stats = [
            'total_documents' => $documents->total(),
            'agendas_count' => $chapter->documents()->where('type', 'agenda')->count(),
            'minutes_count' => $chapter->documents()->where('type', 'minutes')->count(),
            'resources_count' => $chapter->documents()->where('type', 'resource')->count(),
            'total_size' => $chapter->documents()->sum('file_size')
        ];

        return view('admin.chapters.documents.index', compact('chapter', 'documents', 'stats'));
    }

    public function create(Chapter $chapter)
    {
        return view('admin.chapters.documents.create', compact('chapter'));
    }

    public function store(Request $request, Chapter $chapter)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|in:agenda,minutes,resource,other',
            'file' => 'required|file|max:10240', // 10MB max
            'is_private' => 'boolean'
        ]);

        DB::beginTransaction();
        try {
            $file = $request->file('file');
            $path = $file->store('chapter-documents/' . $chapter->id);

            $document = $chapter->documents()->create([
                'title' => $validated['title'],
                'type' => $validated['type'],
                'file_path' => $path,
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'is_private' => $validated['is_private'] ?? false,
                'user_id' => auth()->id()
            ]);

            // Notify members if document is public
            if (!$document->isPrivate()) {
                $chapter->members()
                    ->where('status', 'active')
                    ->each(function ($member) use ($document) {
                        $member->user->notify(new NewChapterDocumentNotification($document));
                    });
            }

            DB::commit();
            return redirect()->route('admin.chapters.documents.show', [$chapter, $document])
                ->with('success', 'Document uploaded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to upload document: ' . $e->getMessage());
        }
    }

    public function show(Chapter $chapter, ChapterDocument $document)
    {
        $document->load('user');
        return view('admin.chapters.documents.show', compact('chapter', 'document'));
    }

    public function edit(Chapter $chapter, ChapterDocument $document)
    {
        return view('admin.chapters.documents.edit', compact('chapter', 'document'));
    }

    public function update(Request $request, Chapter $chapter, ChapterDocument $document)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|in:agenda,minutes,resource,other',
            'is_private' => 'boolean'
        ]);

        $wasPrivate = $document->isPrivate();
        $document->update($validated);

        // Notify members if document becomes public
        if ($wasPrivate && !$document->isPrivate()) {
            $chapter->members()
                ->where('status', 'active')
                ->each(function ($member) use ($document) {
                    $member->user->notify(new NewChapterDocumentNotification($document));
                });
        }

        return redirect()->route('admin.chapters.documents.show', [$chapter, $document])
            ->with('success', 'Document updated successfully.');
    }

    public function destroy(Chapter $chapter, ChapterDocument $document)
    {
        DB::beginTransaction();
        try {
            // Delete the file from storage
            Storage::delete($document->file_path);
            
            $document->delete();
            
            DB::commit();
            return redirect()->route('admin.chapters.documents.index', $chapter)
                ->with('success', 'Document deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete document: ' . $e->getMessage());
        }
    }

    public function download(Chapter $chapter, ChapterDocument $document)
    {
        if (!Storage::exists($document->file_path)) {
            return back()->with('error', 'File not found.');
        }

        return Storage::download(
            $document->file_path,
            $document->title . '.' . pathinfo($document->file_path, PATHINFO_EXTENSION)
        );
    }

    public function makePrivate(Chapter $chapter, ChapterDocument $document)
    {
        $document->update(['is_private' => true]);
        return back()->with('success', 'Document made private successfully.');
    }

    public function makePublic(Chapter $chapter, ChapterDocument $document)
    {
        $document->update(['is_private' => false]);
        
        // Notify members
        $chapter->members()
            ->where('status', 'active')
            ->each(function ($member) use ($document) {
                $member->user->notify(new NewChapterDocumentNotification($document));
            });

        return back()->with('success', 'Document made public successfully.');
    }
} 