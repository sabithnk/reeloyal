<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterEvent;
use App\Models\ChapterAttendance;
use App\Models\ChapterNetworkingActivity;
use App\Models\EventTemplate;
use App\Models\EventLocation;
use App\Models\EventResource;
use App\Models\EventFeedback;
use App\Models\EventBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChapterEventController extends Controller
{
    public function index(Request $request)
    {
        $events = ChapterEvent::with(['chapter', 'organizer', 'location'])
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->type, function ($query, $type) {
                $query->where('type', $type);
            })
            ->when($request->date_from, function ($query, $date) {
                $query->where('start_date', '>=', $date);
            })
            ->when($request->date_to, function ($query, $date) {
                $query->where('end_date', '<=', $date);
            })
            ->latest()
            ->paginate(10);

        return view('admin.chapters.events.index', compact('events'));
    }

    public function create()
    {
        $templates = EventTemplate::where('is_public', true)
            ->orWhere('created_by', auth()->id())
            ->get();

        return view('admin.chapters.events.create', compact('templates'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'chapter_id' => 'required|exists:chapters,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:in_person,virtual,hybrid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'capacity' => 'required|integer|min:1',
            'template_id' => 'nullable|exists:event_templates,id',
            'location_id' => 'nullable|exists:event_locations,id',
            'agenda' => 'nullable|array',
            'materials' => 'nullable|array',
            'settings' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'registration_deadline' => 'nullable|date|before:start_date',
            'cancellation_deadline' => 'nullable|date|before:start_date',
            'waitlist_enabled' => 'boolean',
            'waitlist_capacity' => 'nullable|integer|min:0',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'early_bird_price' => 'nullable|numeric|min:0',
            'early_bird_deadline' => 'nullable|date|before:start_date',
            'group_discount' => 'nullable|numeric|min:0',
            'group_size' => 'nullable|integer|min:2',
            'sponsor_id' => 'nullable|exists:sponsors,id',
            'sponsor_package' => 'nullable|string',
            'sponsor_benefits' => 'nullable|array',
            'sponsor_requirements' => 'nullable|array',
            'sponsor_deadline' => 'nullable|date|before:start_date',
            'sponsor_contact' => 'nullable|string',
            'sponsor_email' => 'nullable|email',
            'sponsor_phone' => 'nullable|string',
            'sponsor_website' => 'nullable|url',
            'sponsor_logo' => 'nullable|image|max:2048',
            'sponsor_banner' => 'nullable|image|max:2048',
            'sponsor_description' => 'nullable|string',
            'sponsor_social_media' => 'nullable|array',
            'sponsor_documents' => 'nullable|array',
            'sponsor_notes' => 'nullable|string'
        ]);

        $validated['organizer_id'] = auth()->id();
        $validated['status'] = 'draft';
        $validated['slug'] = Str::slug($validated['title']);

        if ($request->hasFile('sponsor_logo')) {
            $validated['sponsor_logo'] = $request->file('sponsor_logo')->store('sponsors/logos', 'public');
        }

        if ($request->hasFile('sponsor_banner')) {
            $validated['sponsor_banner'] = $request->file('sponsor_banner')->store('sponsors/banners', 'public');
        }

        $event = ChapterEvent::create($validated);

        if ($request->has('template_id')) {
            $template = EventTemplate::findOrFail($request->template_id);
            $template->incrementUsage();
        }

        return redirect()
            ->route('admin.chapters.events.show', $event)
            ->with('success', 'Event created successfully.');
    }

    public function show(ChapterEvent $event)
    {
        $event->load([
            'chapter',
            'organizer',
            'location',
            'resources',
            'feedback',
            'budgets',
            'registrations'
        ]);

        return view('admin.chapters.events.show', compact('event'));
    }

    public function edit(ChapterEvent $event)
    {
        $templates = EventTemplate::where('is_public', true)
            ->orWhere('created_by', auth()->id())
            ->get();

        $locations = EventLocation::where('event_id', $event->id)
            ->orWhere('is_public', true)
            ->get();

        return view('admin.chapters.events.edit', compact('event', 'templates', 'locations'));
    }

    public function update(Request $request, ChapterEvent $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:in_person,virtual,hybrid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'capacity' => 'required|integer|min:1',
            'template_id' => 'nullable|exists:event_templates,id',
            'location_id' => 'nullable|exists:event_locations,id',
            'agenda' => 'nullable|array',
            'materials' => 'nullable|array',
            'settings' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'registration_deadline' => 'nullable|date|before:start_date',
            'cancellation_deadline' => 'nullable|date|before:start_date',
            'waitlist_enabled' => 'boolean',
            'waitlist_capacity' => 'nullable|integer|min:0',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'early_bird_price' => 'nullable|numeric|min:0',
            'early_bird_deadline' => 'nullable|date|before:start_date',
            'group_discount' => 'nullable|numeric|min:0',
            'group_size' => 'nullable|integer|min:2',
            'sponsor_id' => 'nullable|exists:sponsors,id',
            'sponsor_package' => 'nullable|string',
            'sponsor_benefits' => 'nullable|array',
            'sponsor_requirements' => 'nullable|array',
            'sponsor_deadline' => 'nullable|date|before:start_date',
            'sponsor_contact' => 'nullable|string',
            'sponsor_email' => 'nullable|email',
            'sponsor_phone' => 'nullable|string',
            'sponsor_website' => 'nullable|url',
            'sponsor_logo' => 'nullable|image|max:2048',
            'sponsor_banner' => 'nullable|image|max:2048',
            'sponsor_description' => 'nullable|string',
            'sponsor_social_media' => 'nullable|array',
            'sponsor_documents' => 'nullable|array',
            'sponsor_notes' => 'nullable|string'
        ]);

        $validated['slug'] = Str::slug($validated['title']);

        if ($request->hasFile('sponsor_logo')) {
            if ($event->sponsor_logo) {
                Storage::disk('public')->delete($event->sponsor_logo);
            }
            $validated['sponsor_logo'] = $request->file('sponsor_logo')->store('sponsors/logos', 'public');
        }

        if ($request->hasFile('sponsor_banner')) {
            if ($event->sponsor_banner) {
                Storage::disk('public')->delete($event->sponsor_banner);
            }
            $validated['sponsor_banner'] = $request->file('sponsor_banner')->store('sponsors/banners', 'public');
        }

        $event->update($validated);

        return redirect()
            ->route('admin.chapters.events.show', $event)
            ->with('success', 'Event updated successfully.');
    }

    public function destroy(ChapterEvent $event)
    {
        if ($event->sponsor_logo) {
            Storage::disk('public')->delete($event->sponsor_logo);
        }

        if ($event->sponsor_banner) {
            Storage::disk('public')->delete($event->sponsor_banner);
        }

        $event->delete();

        return redirect()
            ->route('admin.chapters.events.index')
            ->with('success', 'Event deleted successfully.');
    }

    public function publish(ChapterEvent $event)
    {
        $event->update(['status' => 'published']);

        return redirect()
            ->route('admin.chapters.events.show', $event)
            ->with('success', 'Event published successfully.');
    }

    public function cancel(ChapterEvent $event)
    {
        $event->update(['status' => 'cancelled']);

        return redirect()
            ->route('admin.chapters.events.show', $event)
            ->with('success', 'Event cancelled successfully.');
    }

    public function duplicate(ChapterEvent $event)
    {
        $newEvent = $event->replicate();
        $newEvent->title = $event->title . ' (Copy)';
        $newEvent->slug = Str::slug($newEvent->title);
        $newEvent->status = 'draft';
        $newEvent->organizer_id = auth()->id();
        $newEvent->save();

        return redirect()
            ->route('admin.chapters.events.show', $newEvent)
            ->with('success', 'Event duplicated successfully.');
    }

    public function export(ChapterEvent $event)
    {
        $event->load([
            'chapter',
            'organizer',
            'location',
            'resources',
            'feedback',
            'budgets',
            'registrations'
        ]);

        return response()->json($event);
    }

    public function calendar()
    {
        $events = ChapterEvent::with(['chapter', 'location'])
            ->where('status', 'published')
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start' => $event->start_date,
                    'end' => $event->end_date,
                    'url' => route('admin.chapters.events.show', $event),
                    'color' => $event->is_featured ? '#ff0000' : '#3788d8',
                    'textColor' => '#ffffff',
                    'description' => $event->description,
                    'location' => $event->location ? $event->location->name : null,
                    'type' => $event->type
                ];
            });

        return response()->json($events);
    }

    public function attendance(Chapter $chapter, ChapterEvent $event)
    {
        $attendances = $event->attendances()
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('admin.chapters.events.attendance', compact('chapter', 'event', 'attendances'));
    }

    public function updateAttendance(Request $request, Chapter $chapter, ChapterEvent $event, ChapterAttendance $attendance)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:present,absent,substitute',
            'substitute_id' => 'required_if:status,substitute|exists:users,id',
            'notes' => 'nullable|string|max:1000'
        ]);

        $attendance->update($validated);

        return back()->with('success', 'Attendance updated successfully.');
    }

    public function networking(Chapter $chapter, ChapterEvent $event)
    {
        $activities = $event->networkingActivities()
            ->with(['user', 'relatedUser'])
            ->latest()
            ->paginate(20);

        return view('admin.chapters.events.networking', compact('chapter', 'event', 'activities'));
    }

    public function verifyNetworkingActivity(Chapter $chapter, ChapterEvent $event, ChapterNetworkingActivity $activity)
    {
        if (!$activity->isPending()) {
            return back()->with('error', 'This activity has already been processed.');
        }

        $activity->verify(auth()->user());
        return back()->with('success', 'Activity verified successfully.');
    }

    public function disputeNetworkingActivity(Request $request, Chapter $chapter, ChapterEvent $event, ChapterNetworkingActivity $activity)
    {
        if (!$activity->isPending()) {
            return back()->with('error', 'This activity has already been processed.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:1000'
        ]);

        $activity->dispute(auth()->user(), $validated['reason']);
        return back()->with('success', 'Activity disputed successfully.');
    }
} 