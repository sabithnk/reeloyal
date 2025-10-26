<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Business;
use App\Models\LeadTask;
use App\Models\LeadNote;
use App\Models\LeadInteraction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeadManagementService
{
    /**
     * Create a new lead
     */
    public function createLead(array $data, Business $business): Lead
    {
        return Lead::create([
            'business_id' => $business->id,
            'assigned_to_user_id' => $data['assigned_to_user_id'] ?? null,
            'related_reeloyal_user_id' => $data['related_reeloyal_user_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? Lead::STATUS_NEW,
            'source' => $data['source'] ?? Lead::SOURCE_MANUAL,
            'custom_fields' => $data['custom_fields'] ?? [],
            'preferences' => $data['preferences'] ?? [],
            'notes' => $data['notes'] ?? null
        ]);
    }

    /**
     * Update lead status
     */
    public function updateStatus(Lead $lead, string $newStatus): Lead
    {
        $lead->status = $newStatus;
        $lead->save();
        return $lead;
    }

    /**
     * Create a task for a lead
     */
    public function createTask(Lead $lead, array $data): LeadTask
    {
        return LeadTask::create([
            'lead_id' => $lead->id,
            'assigned_to_user_id' => $data['assigned_to_user_id'] ?? $lead->assigned_to_user_id,
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'due_time' => $data['due_time'] ?? null,
            'priority' => $data['priority'] ?? LeadTask::PRIORITY_MEDIUM,
            'reminder_settings' => $data['reminder_settings'] ?? null
        ]);
    }

    /**
     * Create a note for a lead
     */
    public function createNote(Lead $lead, array $data, ?User $user = null): LeadNote
    {
        return LeadNote::create([
            'lead_id' => $lead->id,
            'user_id' => $user ? $user->id : auth()->id(),
            'content' => $data['content'],
            'type' => $data['type'],
            'metadata' => $data['metadata'] ?? null
        ]);
    }

    /**
     * Create an interaction record
     */
    public function createInteraction(Lead $lead, array $data, User $user): LeadInteraction
    {
        return LeadInteraction::create([
            'lead_id' => $lead->id,
            'user_id' => $user->id,
            'type' => $data['type'],
            'data' => $data['data'] ?? null,
            'source' => $data['source'],
            'duration' => $data['duration'] ?? null,
            'location' => $data['location'] ?? null,
            'device_info' => $data['device_info'] ?? null
        ]);
    }

    /**
     * Update last contacted timestamp
     */
    public function updateLastContacted(Lead $lead): Lead
    {
        $lead->last_contacted_at = now();
        $lead->save();
        return $lead;
    }

    /**
     * Count total leads for a business
     */
    public function countLeads(Business $business, array $filters = []): int
    {
        $query = Lead::where('business_id', $business->id);
        return $this->applyFilters($query, $filters)->count();
    }

    /**
     * Count leads by status
     */
    public function countLeadsByStatus(Business $business, array $filters = []): array
    {
        $query = Lead::where('business_id', $business->id);
        $query = $this->applyFilters($query, $filters);
        
        return $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    /**
     * Calculate conversion rate
     */
    public function calculateConversionRate(Business $business, array $filters = []): float
    {
        $query = Lead::where('business_id', $business->id);
        $query = $this->applyFilters($query, $filters);
        
        $totalLeads = $query->count();
        if ($totalLeads === 0) {
            return 0;
        }

        $convertedLeads = $query->where('status', Lead::STATUS_CONVERTED)->count();
        return ($convertedLeads / $totalLeads) * 100;
    }

    /**
     * Calculate average time to convert
     */
    public function calculateAverageTimeToConvert(Business $business, array $filters = []): ?int
    {
        $query = Lead::where('business_id', $business->id)
            ->whereNotNull('converted_at')
            ->whereNotNull('created_at');
        
        $query = $this->applyFilters($query, $filters);
        
        $leads = $query->get();
        if ($leads->isEmpty()) {
            return null;
        }

        $totalDays = $leads->sum(function ($lead) {
            return Carbon::parse($lead->created_at)
                ->diffInDays(Carbon::parse($lead->converted_at));
        });

        return (int) ($totalDays / $leads->count());
    }

    /**
     * Count leads by source
     */
    public function countLeadsBySource(Business $business, array $filters = []): array
    {
        $query = Lead::where('business_id', $business->id);
        $query = $this->applyFilters($query, $filters);
        
        return $query->select('source', DB::raw('count(*) as count'))
            ->groupBy('source')
            ->pluck('count', 'source')
            ->toArray();
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities(Business $business, array $filters = []): Collection
    {
        $query = Lead::where('business_id', $business->id)
            ->with(['notes', 'tasks', 'interactions'])
            ->orderBy('updated_at', 'desc')
            ->limit(10);
        
        $query = $this->applyFilters($query, $filters);
        
        return $query->get();
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, array $filters)
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (isset($filters['assigned_to'])) {
            $query->where('assigned_to_user_id', $filters['assigned_to']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query;
    }
} 