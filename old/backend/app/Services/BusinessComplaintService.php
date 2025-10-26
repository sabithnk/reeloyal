<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessComplaint;
use App\Models\BusinessNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BusinessComplaintService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get complaints for a business
     */
    public function getComplaints(Business $business, array $filters = []): array
    {
        try {
            $query = $business->complaints()
                ->with(['user', 'assignee', 'responses'])
                ->latest();

            // Apply filters
            if (isset($filters['type'])) {
                $query->where('type', $filters['type']);
            }

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (isset($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }

            if (isset($filters['start_date']) && isset($filters['end_date'])) {
                $query->whereBetween('created_at', [
                    $filters['start_date'],
                    $filters['end_date']
                ]);
            }

            $complaints = $query->paginate($filters['per_page'] ?? 15);

            return [
                'complaints' => $complaints->items(),
                'pagination' => [
                    'total' => $complaints->total(),
                    'per_page' => $complaints->perPage(),
                    'current_page' => $complaints->currentPage(),
                    'last_page' => $complaints->lastPage()
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get business complaints', [
                'business_id' => $business->id,
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create a new complaint
     */
    public function createComplaint(Business $business, array $data): BusinessComplaint
    {
        try {
            DB::beginTransaction();

            // Handle attachments
            $attachments = [];
            if (isset($data['attachments'])) {
                foreach ($data['attachments'] as $file) {
                    $path = $file->store('complaints/attachments');
                    $attachments[] = $path;
                }
            }

            $complaint = BusinessComplaint::create([
                'business_id' => $business->id,
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => BusinessComplaint::STATUS_PENDING,
                'attachments' => $attachments
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'new_complaint',
                'title' => 'New Complaint Received',
                'content' => "A new complaint has been submitted: {$complaint->title}",
                'priority' => $complaint->priority,
                'status' => 'sent',
                'data' => [
                    'complaint_id' => $complaint->id,
                    'type' => $complaint->type,
                    'priority' => $complaint->priority,
                    'created_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $complaint;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating complaint: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update complaint status
     */
    public function updateStatus(BusinessComplaint $complaint, array $data): BusinessComplaint
    {
        try {
            DB::beginTransaction();

            $complaint->update([
                'status' => $data['status'],
                'resolution_notes' => $data['resolution_notes'] ?? null,
                'resolved_at' => in_array($data['status'], [
                    BusinessComplaint::STATUS_RESOLVED,
                    BusinessComplaint::STATUS_CLOSED,
                    BusinessComplaint::STATUS_REJECTED
                ]) ? now() : null
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $complaint->business_id,
                'type' => 'complaint_status_updated',
                'title' => 'Complaint Status Updated',
                'content' => "Complaint status has been updated to: {$complaint->status}",
                'priority' => $complaint->priority,
                'status' => 'sent',
                'data' => [
                    'complaint_id' => $complaint->id,
                    'status' => $complaint->status,
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $complaint;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating complaint status: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Add response to complaint
     */
    public function addResponse(BusinessComplaint $complaint, array $data)
    {
        try {
            DB::beginTransaction();

            // Handle attachments
            $attachments = [];
            if (isset($data['attachments'])) {
                foreach ($data['attachments'] as $file) {
                    $path = $file->store('complaints/responses');
                    $attachments[] = $path;
                }
            }

            $response = $complaint->responses()->create([
                'user_id' => auth()->id(),
                'response' => $data['response'],
                'attachments' => $attachments
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $complaint->business_id,
                'type' => 'complaint_response',
                'title' => 'New Complaint Response',
                'content' => "A new response has been added to the complaint",
                'priority' => $complaint->priority,
                'status' => 'sent',
                'data' => [
                    'complaint_id' => $complaint->id,
                    'response_id' => $response->id,
                    'created_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $response;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error adding complaint response: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Assign complaint to staff member
     */
    public function assignComplaint(BusinessComplaint $complaint, int $userId): BusinessComplaint
    {
        try {
            DB::beginTransaction();

            $complaint->update([
                'assigned_to' => $userId,
                'status' => BusinessComplaint::STATUS_IN_PROGRESS
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $complaint->business_id,
                'type' => 'complaint_assigned',
                'title' => 'Complaint Assigned',
                'content' => "Complaint has been assigned to a staff member",
                'priority' => $complaint->priority,
                'status' => 'sent',
                'data' => [
                    'complaint_id' => $complaint->id,
                    'assigned_to' => $userId,
                    'assigned_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $complaint;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error assigning complaint: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get complaint statistics
     */
    public function getStatistics(Business $business): array
    {
        try {
            $total = $business->complaints()->count();
            $byStatus = $business->complaints()
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray();

            $byType = $business->complaints()
                ->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->get()
                ->pluck('count', 'type')
                ->toArray();

            $byPriority = $business->complaints()
                ->select('priority', DB::raw('count(*) as count'))
                ->groupBy('priority')
                ->get()
                ->pluck('count', 'priority')
                ->toArray();

            $avgResolutionTime = $business->complaints()
                ->whereNotNull('resolved_at')
                ->select(DB::raw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours'))
                ->first()
                ->avg_hours;

            return [
                'total' => $total,
                'by_status' => $byStatus,
                'by_type' => $byType,
                'by_priority' => $byPriority,
                'avg_resolution_time_hours' => round($avgResolutionTime, 2)
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get complaint statistics', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 