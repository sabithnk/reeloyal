<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventTemplate;
use App\Models\EventTag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventTemplateController extends Controller
{
    public function index()
    {
        $templates = EventTemplate::with('creator')
            ->when(request('search'), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->when(request('category'), function ($query, $category) {
                $query->where('category', $category);
            })
            ->when(request('type'), function ($query, $type) {
                $query->where('type', $type);
            })
            ->when(request('sort'), function ($query, $sort) {
                switch ($sort) {
                    case 'most_used':
                        $query->orderBy('usage_count', 'desc');
                        break;
                    case 'recently_used':
                        $query->orderBy('last_used_at', 'desc');
                        break;
                    default:
                        $query->latest();
                }
            }, function ($query) {
                $query->latest();
            })
            ->paginate(10);

        return view('admin.chapters.events.templates.index', compact('templates'));
    }

    public function create()
    {
        $tags = EventTag::where('is_active', true)->get();
        return view('admin.chapters.events.templates.create', compact('tags'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|string',
            'type' => 'required|in:in_person,virtual,hybrid',
            'duration' => 'required|integer|min:1',
            'capacity' => 'nullable|integer|min:1',
            'is_public' => 'boolean',
            'default_agenda' => 'nullable|array',
            'default_materials' => 'nullable|array',
            'default_settings' => 'nullable|array',
            'best_practices' => 'nullable|string',
            'tags' => 'nullable|array'
        ]);

        $validated['created_by'] = auth()->id();

        $template = EventTemplate::create($validated);

        if ($request->has('tags')) {
            $template->tags()->attach($request->tags);
        }

        return redirect()
            ->route('admin.chapters.events.templates.show', $template)
            ->with('success', 'Template created successfully.');
    }

    public function show(EventTemplate $template)
    {
        $template->load('creator', 'tags');
        return view('admin.chapters.events.templates.show', compact('template'));
    }

    public function edit(EventTemplate $template)
    {
        $tags = EventTag::where('is_active', true)->get();
        $template->load('tags');
        return view('admin.chapters.events.templates.edit', compact('template', 'tags'));
    }

    public function update(Request $request, EventTemplate $template)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|string',
            'type' => 'required|in:in_person,virtual,hybrid',
            'duration' => 'required|integer|min:1',
            'capacity' => 'nullable|integer|min:1',
            'is_public' => 'boolean',
            'default_agenda' => 'nullable|array',
            'default_materials' => 'nullable|array',
            'default_settings' => 'nullable|array',
            'best_practices' => 'nullable|string',
            'tags' => 'nullable|array'
        ]);

        $template->update($validated);

        if ($request->has('tags')) {
            $template->tags()->sync($request->tags);
        }

        return redirect()
            ->route('admin.chapters.events.templates.show', $template)
            ->with('success', 'Template updated successfully.');
    }

    public function destroy(EventTemplate $template)
    {
        $template->delete();

        return redirect()
            ->route('admin.chapters.events.templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    public function toggleVisibility(EventTemplate $template)
    {
        $template->update(['is_public' => !$template->is_public]);

        return redirect()
            ->route('admin.chapters.events.templates.show', $template)
            ->with('success', 'Template visibility updated successfully.');
    }

    public function createFromEvent(Request $request, $eventId)
    {
        $event = ChapterEvent::findOrFail($eventId);

        $template = EventTemplate::create([
            'name' => $event->title . ' Template',
            'description' => 'Template created from event: ' . $event->title,
            'category' => $event->category,
            'type' => $event->type,
            'duration' => $event->duration,
            'capacity' => $event->capacity,
            'is_public' => false,
            'created_by' => auth()->id(),
            'default_agenda' => $event->agenda,
            'default_materials' => $event->materials,
            'default_settings' => $event->settings
        ]);

        return redirect()
            ->route('admin.chapters.events.templates.show', $template)
            ->with('success', 'Template created from event successfully.');
    }

    public function export(EventTemplate $template)
    {
        $data = [
            'id' => $template->id,
            'name' => $template->name,
            'description' => $template->description,
            'category' => $template->category,
            'type' => $template->type,
            'duration' => $template->duration,
            'capacity' => $template->capacity,
            'is_public' => $template->is_public,
            'created_by' => $template->creator ? $template->creator->name : null,
            'created_at' => $template->created_at->format('Y-m-d H:i:s'),
            'usage_count' => $template->usage_count,
            'last_used_at' => $template->last_used_at ? $template->last_used_at->format('Y-m-d H:i:s') : null,
            'tags' => $template->tags->pluck('name')->join(', '),
            'default_agenda' => $template->default_agenda,
            'default_materials' => $template->default_materials,
            'default_settings' => $template->default_settings,
            'best_practices' => $template->best_practices
        ];

        return response()->json($data);
    }
} 