<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\CrmService;
use App\Services\WorkflowService;
use App\Models\Lead;
use App\Models\CrmWorkflow;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Admin\CreateWorkflowRequest;
use App\Http\Requests\Admin\UpdateWorkflowRequest;
use App\Http\Resources\LeadResource;
use App\Http\Resources\CrmWorkflowResource;
use App\Http\Resources\BusinessResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminCrmController extends Controller
{
    protected $crmService;
    protected $workflowService;

    public function __construct(
        CrmService $crmService,
        WorkflowService $workflowService
    ) {
        $this->crmService = $crmService;
        $this->workflowService = $workflowService;
    }

    /**
     * Get all leads across all businesses
     */
    public function getAllLeads(Request $request): JsonResponse
    {
        $filters = $request->all();
        
        $leads = Lead::with(['business', 'assignedTo', 'workflow', 'tasks', 'notes', 'interactions'])
            ->when(isset($filters['business_id']), function ($query) use ($filters) {
                return $query->where('business_id', $filters['business_id']);
            })
            ->when(isset($filters['status']), function ($query) use ($filters) {
                return $query->where('status', $filters['status']);
            })
            ->when(isset($filters['source']), function ($query) use ($filters) {
                return $query->where('source', $filters['source']);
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
     * Get all workflows
     */
    public function getAllWorkflows(): JsonResponse
    {
        $workflows = CrmWorkflow::with('leads')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'workflows' => CrmWorkflowResource::collection($workflows)
        ]);
    }

    /**
     * Create a new workflow
     */
    public function createWorkflow(CreateWorkflowRequest $request): JsonResponse
    {
        $workflow = CrmWorkflow::create($request->validated());
        
        return response()->json([
            'message' => 'Workflow created successfully',
            'workflow' => new CrmWorkflowResource($workflow)
        ], 201);
    }

    /**
     * Update a workflow
     */
    public function updateWorkflow(UpdateWorkflowRequest $request, CrmWorkflow $workflow): JsonResponse
    {
        $workflow->update($request->validated());
        
        return response()->json([
            'message' => 'Workflow updated successfully',
            'workflow' => new CrmWorkflowResource($workflow)
        ]);
    }

    /**
     * Delete a workflow
     */
    public function deleteWorkflow(CrmWorkflow $workflow): JsonResponse
    {
        // Check if workflow is in use
        if ($workflow->leads()->exists()) {
            return response()->json([
                'message' => 'Cannot delete workflow that is in use by leads'
            ], 422);
        }
        
        $workflow->delete();
        
        return response()->json([
            'message' => 'Workflow deleted successfully'
        ]);
    }

    /**
     * Get system-wide CRM statistics
     */
    public function getSystemStatistics(Request $request): JsonResponse
    {
        $filters = $request->all();
        
        $statistics = [
            'total_leads' => Lead::when(isset($filters['date_from']), function ($query) use ($filters) {
                return $query->where('created_at', '>=', $filters['date_from']);
            })->count(),
            'leads_by_status' => Lead::select('status', DB::raw('count(*) as count'))
                ->when(isset($filters['date_from']), function ($query) use ($filters) {
                    return $query->where('created_at', '>=', $filters['date_from']);
                })
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'leads_by_source' => Lead::select('source', DB::raw('count(*) as count'))
                ->when(isset($filters['date_from']), function ($query) use ($filters) {
                    return $query->where('created_at', '>=', $filters['date_from']);
                })
                ->groupBy('source')
                ->pluck('count', 'source')
                ->toArray(),
            'conversion_rate' => $this->calculateSystemConversionRate($filters),
            'business_performance' => $this->getBusinessPerformance($filters)
        ];
        
        return response()->json([
            'statistics' => $statistics
        ]);
    }

    /**
     * Get business-specific CRM statistics
     */
    public function getBusinessStatistics(Business $business, Request $request): JsonResponse
    {
        $filters = $request->all();
        $filters['business_id'] = $business->id;
        
        $statistics = $this->crmService->getLeadStatistics($business, $filters);
        
        return response()->json([
            'business' => new BusinessResource($business),
            'statistics' => $statistics
        ]);
    }

    /**
     * Calculate system-wide conversion rate
     */
    protected function calculateSystemConversionRate(array $filters = []): float
    {
        $query = Lead::when(isset($filters['date_from']), function ($query) use ($filters) {
            return $query->where('created_at', '>=', $filters['date_from']);
        });
        
        $totalLeads = $query->count();
        if ($totalLeads === 0) {
            return 0;
        }

        $convertedLeads = $query->where('status', Lead::STATUS_CONVERTED)->count();
        return ($convertedLeads / $totalLeads) * 100;
    }

    /**
     * Get business performance metrics
     */
    protected function getBusinessPerformance(array $filters = []): array
    {
        $businesses = Business::with(['leads' => function ($query) use ($filters) {
            if (isset($filters['date_from'])) {
                $query->where('created_at', '>=', $filters['date_from']);
            }
        }])->get();

        return $businesses->map(function ($business) {
            $totalLeads = $business->leads->count();
            $convertedLeads = $business->leads->where('status', Lead::STATUS_CONVERTED)->count();
            
            return [
                'business_id' => $business->id,
                'business_name' => $business->name,
                'total_leads' => $totalLeads,
                'converted_leads' => $convertedLeads,
                'conversion_rate' => $totalLeads > 0 ? ($convertedLeads / $totalLeads) * 100 : 0,
                'average_time_to_convert' => $this->calculateAverageTimeToConvert($business)
            ];
        })->toArray();
    }

    /**
     * Calculate average time to convert for a business
     */
    protected function calculateAverageTimeToConvert(Business $business): ?int
    {
        $convertedLeads = $business->leads()
            ->whereNotNull('converted_at')
            ->whereNotNull('created_at')
            ->get();

        if ($convertedLeads->isEmpty()) {
            return null;
        }

        $totalDays = $convertedLeads->sum(function ($lead) {
            return Carbon::parse($lead->created_at)
                ->diffInDays(Carbon::parse($lead->converted_at));
        });

        return (int) ($totalDays / $convertedLeads->count());
    }
} 