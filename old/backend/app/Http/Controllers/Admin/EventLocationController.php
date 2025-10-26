<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChapterEvent;
use App\Models\EventLocation;
use App\Models\LocationAmenity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventLocationController extends Controller
{
    public function index(ChapterEvent $event)
    {
        $locations = $event->locations()->with('amenities')->latest()->paginate(10);
        return view('admin.chapters.events.locations.index', compact('event', 'locations'));
    }

    public function create(ChapterEvent $event)
    {
        $amenities = LocationAmenity::where('is_active', true)->get();
        return view('admin.chapters.events.locations.create', compact('event', 'amenities'));
    }

    public function store(Request $request, ChapterEvent $event)
    {
        $validated = $this->validateLocation($request);
        $location = $event->locations()->create($validated);

        if ($request->has('amenities')) {
            $location->amenities()->attach($request->amenities);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('location-images', 'public');
                $location->images()->create([
                    'path' => $path,
                    'filename' => $image->getClientOriginalName(),
                    'mime_type' => $image->getMimeType(),
                    'size' => $image->getSize()
                ]);
            }
        }

        if ($request->is_primary) {
            $location->makePrimary();
        }

        return redirect()
            ->route('admin.chapters.events.locations.show', [$event, $location])
            ->with('success', 'Location created successfully.');
    }

    public function show(ChapterEvent $event, EventLocation $location)
    {
        $location->load('amenities', 'images');
        return view('admin.chapters.events.locations.show', compact('event', 'location'));
    }

    public function edit(ChapterEvent $event, EventLocation $location)
    {
        $amenities = LocationAmenity::where('is_active', true)->get();
        $location->load('amenities', 'images');
        return view('admin.chapters.events.locations.edit', compact('event', 'location', 'amenities'));
    }

    public function update(Request $request, ChapterEvent $event, EventLocation $location)
    {
        $validated = $this->validateLocation($request);
        $location->update($validated);

        if ($request->has('amenities')) {
            $location->amenities()->sync($request->amenities);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('location-images', 'public');
                $location->images()->create([
                    'path' => $path,
                    'filename' => $image->getClientOriginalName(),
                    'mime_type' => $image->getMimeType(),
                    'size' => $image->getSize()
                ]);
            }
        }

        if ($request->is_primary) {
            $location->makePrimary();
        }

        return redirect()
            ->route('admin.chapters.events.locations.show', [$event, $location])
            ->with('success', 'Location updated successfully.');
    }

    public function destroy(ChapterEvent $event, EventLocation $location)
    {
        foreach ($location->images as $image) {
            Storage::disk('public')->delete($image->path);
        }
        $location->delete();

        return redirect()
            ->route('admin.chapters.events.locations.index', $event)
            ->with('success', 'Location deleted successfully.');
    }

    public function makePrimary(ChapterEvent $event, EventLocation $location)
    {
        $location->makePrimary();
        return redirect()
            ->route('admin.chapters.events.locations.show', [$event, $location])
            ->with('success', 'Location set as primary successfully.');
    }

    public function deleteImage(ChapterEvent $event, EventLocation $location, $imageId)
    {
        $image = $location->images()->findOrFail($imageId);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return redirect()
            ->route('admin.chapters.events.locations.edit', [$event, $location])
            ->with('success', 'Image deleted successfully.');
    }

    public function export(ChapterEvent $event)
    {
        $locations = $event->locations()
            ->with('amenities')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => $item->type,
                    'address' => $item->full_address,
                    'capacity' => $item->capacity,
                    'status' => $item->status,
                    'is_primary' => $item->is_primary,
                    'amenities' => $item->amenities->pluck('name')->join(', '),
                    'images' => $item->images->count()
                ];
            });

        return response()->json($locations);
    }

    private function validateLocation(Request $request)
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:physical,virtual,hybrid',
            'address' => 'required_if:type,physical,hybrid|nullable|string',
            'city' => 'required_if:type,physical,hybrid|nullable|string',
            'state' => 'required_if:type,physical,hybrid|nullable|string',
            'country' => 'required_if:type,physical,hybrid|nullable|string',
            'postal_code' => 'required_if:type,physical,hybrid|nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'capacity' => 'required_if:type,physical,hybrid|nullable|integer|min:1',
            'room_number' => 'nullable|string',
            'floor' => 'nullable|string',
            'building' => 'nullable|string',
            'directions' => 'nullable|string',
            'parking_info' => 'nullable|string',
            'accessibility_info' => 'nullable|string',
            'virtual_meeting_url' => 'required_if:type,virtual,hybrid|nullable|url',
            'virtual_meeting_platform' => 'required_if:type,virtual,hybrid|nullable|string',
            'virtual_meeting_instructions' => 'nullable|string',
            'contact_name' => 'nullable|string',
            'contact_phone' => 'nullable|string',
            'contact_email' => 'nullable|email',
            'is_primary' => 'boolean',
            'status' => 'required|in:active,inactive,pending,cancelled',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'image|max:2048'
        ]);
    }
} 