<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChapterEvent;
use App\Models\EventResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventResourceController extends Controller
{
    public function index(ChapterEvent $event)
    {
        $resources = $event->resources()
            ->with('uploader')
            ->latest()
            ->paginate(10);

        return view('admin.chapters.events.resources.index', compact('event', 'resources'));
    }

    public function create(ChapterEvent $event)
    {
        return view('admin.chapters.events.resources.create', compact('event'));
    }

    public function store(Request $request, ChapterEvent $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:document,presentation,video,audio,link,image',
            'file' => 'required_if:type,not_in:link|file|max:10240',
            'url' => 'required_if:type,link|nullable|url',
            'is_public' => 'boolean'
        ]);

        $validated['uploaded_by'] = auth()->id();

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $validated['file_path'] = $file->store('event-resources', 'public');
            $validated['file_name'] = $file->getClientOriginalName();
            $validated['file_size'] = $file->getSize();
            $validated['file_type'] = $file->getMimeType();
        }

        $resource = $event->resources()->create($validated);

        return redirect()
            ->route('admin.chapters.events.resources.show', [$event, $resource])
            ->with('success', 'Resource uploaded successfully.');
    }

    public function show(ChapterEvent $event, EventResource $resource)
    {
        $resource->load('uploader', 'downloads', 'views');

        return view('admin.chapters.events.resources.show', compact('event', 'resource'));
    }

    public function edit(ChapterEvent $event, EventResource $resource)
    {
        return view('admin.chapters.events.resources.edit', compact('event', 'resource'));
    }

    public function update(Request $request, ChapterEvent $event, EventResource $resource)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_public' => 'boolean'
        ]);

        $resource->update($validated);

        return redirect()
            ->route('admin.chapters.events.resources.show', [$event, $resource])
            ->with('success', 'Resource updated successfully.');
    }

    public function destroy(ChapterEvent $event, EventResource $resource)
    {
        if ($resource->file_path) {
            Storage::disk('public')->delete($resource->file_path);
        }

        $resource->delete();

        return redirect()
            ->route('admin.chapters.events.resources.index', $event)
            ->with('success', 'Resource deleted successfully.');
    }

    public function download(ChapterEvent $event, EventResource $resource)
    {
        if (!$resource->is_file) {
            return redirect()->back()->with('error', 'This resource is not a file.');
        }

        $resource->incrementDownloadCount();

        return Storage::disk('public')->download(
            $resource->file_path,
            $resource->file_name
        );
    }

    public function toggleVisibility(ChapterEvent $event, EventResource $resource)
    {
        $resource->update(['is_public' => !$resource->is_public]);

        return redirect()
            ->route('admin.chapters.events.resources.show', [$event, $resource])
            ->with('success', 'Resource visibility updated successfully.');
    }

    public function preview(ChapterEvent $event, EventResource $resource)
    {
        if (!$resource->is_file) {
            return redirect()->back()->with('error', 'This resource is not a file.');
        }

        $resource->incrementViewCount();

        $previewableTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'video/mp4',
            'audio/mpeg'
        ];

        if (!in_array($resource->file_type, $previewableTypes)) {
            return redirect()->back()->with('error', 'This file type cannot be previewed.');
        }

        return view('admin.chapters.events.resources.preview', compact('event', 'resource'));
    }
} 