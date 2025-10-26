<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\CrmService;
use App\Services\LeadManagementService;
use App\Services\WorkflowService;
use App\Models\Lead;
use App\Models\CrmWorkflow;
use App\Models\LeadTask;
use App\Models\LeadNote;
use App\Models\LeadInteraction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Crm\CreateLeadRequest;
use App\Http\Requests\Crm\UpdateLeadRequest;
use App\Http\Requests\Crm\CreateTaskRequest;
use App\Http\Requests\Crm\CreateNoteRequest;
use App\Http\Requests\Crm\RecordInteractionRequest;
use App\Http\Resources\LeadResource;
use App\Http\Resources\LeadTaskResource;
use App\Http\Resources\LeadNoteResource;
use App\Http\Resources\LeadInteractionResource;
use App\Http\Resources\CrmWorkflowResource;
use Illuminate\Support\Facades\Auth;

class CrmController extends Controller
{
    protected $crmService;
    protected $leadManagementService;
    protected $workflowService;

    public function __construct(
        CrmService $crmService,
        LeadManagementService $leadManagementService,
        WorkflowService $workflowService
    ) {
        $this->crmService = $crmService;
        $this->leadManagementService = $leadManagementService;
        $this->workflowService = $workflowService;
    }

    /**
     * Get all leads for the business
     */
    public function getLeads(Request $request): JsonResponse
    {
        $business = Auth::user()->business;
        $filters = $request->all();
        
        $leads = Lead::where('business_id', $business->id)
            ->with(['assignedTo', 'workflow', 'tasks', 'notes', 'interactions'])
            ->when(isset($filters['status']), function ($query) use ($filters) {
                return $query->where('status', $filters['status']);
            })
            ->when(isset($filters['source']), function ($query) use ($filters) {
                return $query->where('source', $filters['source']);
            })
            ->when(isset($filters['assigned_to']), function ($query) use ($filters) {
                return $query->where('assigned_to_user_id', $filters['assigned_to']);
            })
            ->when(isset($filters['search']), function ($query) use ($filters) {
                return $query->where(function ($q) use ($filters) {
                    $q->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('email', 'like', "%{$filters['search']}%")
                        ->orWhere('phone', 'like', "%{$filters['search']}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'leads' => LeadResource::collection($leads),
            'pagination' => [
                'total' => $leads->total(),
                'per_page' => $leads->perPage(),
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage()
            ]
        ]);
    }

    /**
     * Create a new lead
     */
    public function createLead(CreateLeadRequest $request): JsonResponse
    {
        $business = Auth::user()->business;
        $lead = $this->crmService->createLead($request->validated(), $business);

        return response()->json([
            'message' => 'Lead created successfully',
            'lead' => new LeadResource($lead)
        ], 201);
    }

    /**
     * Get a specific lead
     */
    public function getLead(Lead $lead): JsonResponse
    {
        $this->authorize('view', $lead);
        
        $lead->load(['assignedTo', 'workflow', 'tasks', 'notes', 'interactions']);
        
        return response()->json([
            'lead' => new LeadResource($lead)
        ]);
    }

    /**
     * Update a lead
     */
    public function updateLead(UpdateLeadRequest $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $lead = $this->leadManagementService->updateLead($lead, $request->validated());
        
        return response()->json([
            'message' => 'Lead updated successfully',
            'lead' => new LeadResource($lead)
        ]);
    }

    /**
     * Update lead status
     */
    public function updateLeadStatus(Request $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $request->validate([
            'status' => 'required|string|in:' . implode(',', Lead::STATUSES)
        ]);
        
        $lead = $this->crmService->updateLeadStatus($lead, $request->status);
        
        return response()->json([
            'message' => 'Lead status updated successfully',
            'lead' => new LeadResource($lead)
        ]);
    }

    /**
     * Create a task for a lead
     */
    public function createTask(CreateTaskRequest $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $task = $this->leadManagementService->createTask($lead, $request->validated());
        
        return response()->json([
            'message' => 'Task created successfully',
            'task' => new LeadTaskResource($task)
        ], 201);
    }

    /**
     * Update a task
     */
    public function updateTask(Request $request, Lead $lead, LeadTask $task): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'due_date' => 'sometimes|required|date',
            'due_time' => 'sometimes|nullable|date_format:H:i',
            'priority' => 'sometimes|required|string|in:' . implode(',', LeadTask::PRIORITIES),
            'is_completed' => 'sometimes|required|boolean'
        ]);
        
        $task->update($request->validated());
        
        return response()->json([
            'message' => 'Task updated successfully',
            'task' => new LeadTaskResource($task)
        ]);
    }

    /**
     * Create a note for a lead
     */
    public function createNote(CreateNoteRequest $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $note = $this->leadManagementService->createNote($lead, $request->validated());
        
        return response()->json([
            'message' => 'Note created successfully',
            'note' => new LeadNoteResource($note)
        ], 201);
    }

    /**
     * Record an interaction with a lead
     */
    public function recordInteraction(RecordInteractionRequest $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $interaction = $this->crmService->recordInteraction(
            $lead,
            $request->validated(),
            Auth::user()
        );
        
        return response()->json([
            'message' => 'Interaction recorded successfully',
            'interaction' => new LeadInteractionResource($interaction)
        ], 201);
    }

    /**
     * Convert a lead to a customer
     */
    public function convertLead(Request $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);
        
        $request->validate([
            'conversion_data' => 'required|array'
        ]);
        
        $lead = $this->crmService->convertLead($lead, $request->conversion_data, Auth::user());
        
        return response()->json([
            'message' => 'Lead converted successfully',
            'lead' => new LeadResource($lead)
        ]);
    }

    /**
     * Get available workflows for the business
     */
    public function getWorkflows(): JsonResponse
    {
        $business = Auth::user()->business;
        $workflows = CrmWorkflow::where('industry_category', $business->industry_category)
            ->where('is_active', true)
            ->get();
        
        return response()->json([
            'workflows' => CrmWorkflowResource::collection($workflows)
        ]);
    }

    /**
     * Get CRM statistics
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $business = Auth::user()->business;
        $filters = $request->all();
        
        $statistics = $this->crmService->getLeadStatistics($business, $filters);
        
        return response()->json([
            'statistics' => $statistics
        ]);
    }

    /**
     * Get workflow statistics
     */
    public function getWorkflowStatistics(CrmWorkflow $workflow): JsonResponse
    {
        $this->authorize('view', $workflow);
        
        $statistics = $this->workflowService->getWorkflowStatistics($workflow);
        
        return response()->json([
            'statistics' => $statistics
        ]);
    }
} 