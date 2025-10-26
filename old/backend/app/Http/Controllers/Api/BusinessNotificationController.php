<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationRequest;
use App\Http\Requests\UpdateNotificationRequest;
use App\Http\Resources\BusinessNotificationResource;
use App\Models\Business;
use App\Models\BusinessNotification;
use App\Services\BusinessNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class BusinessNotificationController extends Controller
{
    protected $notificationService;

    public function __construct(BusinessNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Get notifications
     */
    public function index(Request $request, Business $business)
    {
        $query = $business->notifications()
            ->when($request->type, function ($query, $type) {
                return $query->where('type', $type);
            })
            ->when($request->priority, function ($query, $priority) {
                return $query->where('priority', $priority);
            })
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->is_read, function ($query, $isRead) {
                return $isRead ? $query->whereNotNull('read_at') : $query->whereNull('read_at');
            })
            ->when($request->is_archived, function ($query, $isArchived) {
                return $isArchived ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at');
            })
            ->when($request->sort_by, function ($query, $sortBy) use ($request) {
                $direction = $request->sort_direction === 'desc' ? 'desc' : 'asc';
                return $query->orderBy($sortBy, $direction);
            }, function ($query) {
                return $query->latest();
            });

        $notifications = $query->paginate($request->per_page ?? 15);

        return BusinessNotificationResource::collection($notifications);
    }

    /**
     * Create notification
     */
    public function store(Request $request, Business $business)
    {
        $request->validate([
            'type' => 'required|string|in:order,review,loyalty,system,promotion',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'priority' => 'required|string|in:low,medium,high',
            'status' => 'required|string|in:draft,scheduled,sent',
            'scheduled_at' => 'required_if:status,scheduled|nullable|date|after:now',
            'recipients' => 'required|array',
            'recipients.*.type' => 'required|string|in:all,customers,staff',
            'recipients.*.ids' => 'required_if:recipients.*.type,customers,staff|array',
            'channels' => 'required|array',
            'channels.*' => 'required|string|in:email,push,sms',
            'data' => 'nullable|array',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png|max:2048',
            'conditions' => 'nullable|array',
            'template_id' => 'nullable|exists:notification_templates,id',
            'template_data' => 'nullable|array'
        ]);

        $notification = $business->notifications()->create([
            'type' => $request->type,
            'title' => $request->title,
            'message' => $request->message,
            'priority' => $request->priority,
            'status' => $request->status,
            'scheduled_at' => $request->scheduled_at,
            'recipients' => $request->recipients,
            'channels' => $request->channels,
            'data' => $request->data,
            'conditions' => $request->conditions,
            'template_id' => $request->template_id,
            'template_data' => $request->template_data
        ]);

        // Handle attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('notifications', 'public');
                $notification->attachments()->create([
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                    'type' => $file->getMimeType()
                ]);
            }
        }

        return new BusinessNotificationResource($notification);
    }

    /**
     * Show notification
     */
    public function show(Business $business, BusinessNotification $notification)
    {
        return new BusinessNotificationResource($notification);
    }

    /**
     * Update notification
     */
    public function update(Request $request, Business $business, BusinessNotification $notification)
    {
        $request->validate([
            'type' => 'sometimes|required|string|in:order,review,loyalty,system,promotion',
            'title' => 'sometimes|required|string|max:255',
            'message' => 'sometimes|required|string|max:1000',
            'priority' => 'sometimes|required|string|in:low,medium,high',
            'status' => 'sometimes|required|string|in:draft,scheduled,sent',
            'scheduled_at' => 'required_if:status,scheduled|nullable|date|after:now',
            'recipients' => 'sometimes|required|array',
            'recipients.*.type' => 'required|string|in:all,customers,staff',
            'recipients.*.ids' => 'required_if:recipients.*.type,customers,staff|array',
            'channels' => 'sometimes|required|array',
            'channels.*' => 'required|string|in:email,push,sms',
            'data' => 'nullable|array',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png|max:2048',
            'conditions' => 'nullable|array',
            'template_id' => 'nullable|exists:notification_templates,id',
            'template_data' => 'nullable|array'
        ]);

        $notification->update([
            'type' => $request->type ?? $notification->type,
            'title' => $request->title ?? $notification->title,
            'message' => $request->message ?? $notification->message,
            'priority' => $request->priority ?? $notification->priority,
            'status' => $request->status ?? $notification->status,
            'scheduled_at' => $request->scheduled_at ?? $notification->scheduled_at,
            'recipients' => $request->recipients ?? $notification->recipients,
            'channels' => $request->channels ?? $notification->channels,
            'data' => $request->data ?? $notification->data,
            'conditions' => $request->conditions ?? $notification->conditions,
            'template_id' => $request->template_id ?? $notification->template_id,
            'template_data' => $request->template_data ?? $notification->template_data
        ]);

        // Handle attachments
        if ($request->hasFile('attachments')) {
            // Delete old attachments
            foreach ($notification->attachments as $attachment) {
                Storage::disk('public')->delete($attachment->path);
                $attachment->delete();
            }

            // Upload new attachments
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('notifications', 'public');
                $notification->attachments()->create([
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                    'type' => $file->getMimeType()
                ]);
            }
        }

        return new BusinessNotificationResource($notification);
    }

    /**
     * Delete notification
     */
    public function destroy(Business $business, BusinessNotification $notification)
    {
        // Delete attachments
        foreach ($notification->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->path);
            $attachment->delete();
        }

        $notification->delete();

        return response()->json(['message' => 'Notification deleted successfully']);
    }

    /**
     * Send notification
     */
    public function send(Business $business, BusinessNotification $notification)
    {
        if ($notification->status === 'sent') {
            return response()->json(['message' => 'Notification has already been sent'], 400);
        }

        if ($notification->status === 'scheduled' && $notification->scheduled_at > now()) {
            return response()->json(['message' => 'Notification is scheduled for a future time'], 400);
        }

        $notification->update([
            'status' => 'sent',
            'sent_at' => now()
        ]);

        // Trigger notification sending event
        event(new NotificationSent($notification));

        return new BusinessNotificationResource($notification);
    }

    /**
     * Schedule notification
     */
    public function schedule(Request $request, Business $business, BusinessNotification $notification)
    {
        $request->validate([
            'scheduled_at' => 'required|date|after:now'
        ]);

        $notification->update([
            'status' => 'scheduled',
            'scheduled_at' => $request->scheduled_at
        ]);

        return new BusinessNotificationResource($notification);
    }

    /**
     * Unschedule notification
     */
    public function unschedule(Business $business, BusinessNotification $notification)
    {
        if ($notification->status !== 'scheduled') {
            return response()->json(['message' => 'Notification is not scheduled'], 400);
        }

        $notification->update([
            'status' => 'draft',
            'scheduled_at' => null
        ]);

        return new BusinessNotificationResource($notification);
    }

    /**
     * Archive notification
     */
    public function archive(Business $business, BusinessNotification $notification)
    {
        $notification->update(['is_archived' => true]);

        return new BusinessNotificationResource($notification);
    }

    /**
     * Unarchive notification
     */
    public function unarchive(Business $business, BusinessNotification $notification)
    {
        $notification->update(['is_archived' => false]);

        return new BusinessNotificationResource($notification);
    }

    /**
     * Get notification statistics
     */
    public function getStats(Business $business)
    {
        try {
            $stats = $this->notificationService->getNotificationStats($business);
            return response()->json(['data' => $stats]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get available notification types
     */
    public function getTypes()
    {
        return response()->json(['types' => BusinessNotification::TYPES]);
    }

    /**
     * Get available notification priorities
     */
    public function getPriorities()
    {
        return response()->json(['priorities' => BusinessNotification::PRIORITIES]);
    }

    /**
     * Get available notification statuses
     */
    public function getStatuses()
    {
        return response()->json(['statuses' => BusinessNotification::STATUSES]);
    }
} 