<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\CrmWorkflow;
use App\Models\LeadTask;
use App\Models\LeadNote;
use App\Models\LeadInteraction;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Exceptions\CrmException;

class CrmService
{
    protected $leadManagementService;
    protected $workflowService;
    protected $taskReminderService;
    protected $notificationService;

    public function __construct(
        LeadManagementService $leadManagementService,
        WorkflowService $workflowService,
        TaskReminderService $taskReminderService,
        NotificationService $notificationService
    ) {
        $this->leadManagementService = $leadManagementService;
        $this->workflowService = $workflowService;
        $this->taskReminderService = $taskReminderService;
        $this->notificationService = $notificationService;
    }

    /**
     * Create a new lead with workflow assignment
     */
    public function createLead(array $data, Business $business): Lead
    {
        try {
            DB::beginTransaction();

            // Create the lead
            $lead = $this->leadManagementService->createLead($data, $business);

            // Assign workflow if specified
            if (isset($data['workflow_id'])) {
                $workflow = CrmWorkflow::findOrFail($data['workflow_id']);
                $this->workflowService->assignWorkflow($lead, $workflow);
            } else {
                // Assign default workflow for the business's industry
                $defaultWorkflow = $this->workflowService->getDefaultWorkflow($business->industry_category);
                $this->workflowService->assignWorkflow($lead, $defaultWorkflow);
            }

            // Create initial tasks if specified
            if (isset($data['initial_tasks'])) {
                foreach ($data['initial_tasks'] as $taskData) {
                    $this->leadManagementService->createTask($lead, $taskData);
                }
            }

            // Create initial note if provided
            if (isset($data['initial_note'])) {
                $this->leadManagementService->createNote($lead, [
                    'content' => $data['initial_note'],
                    'type' => LeadNote::TYPE_GENERAL
                ]);
            }

            // Notify assigned user
            if ($lead->assigned_to_user_id) {
                $this->notificationService->sendLeadAssignedNotification($lead);
            }

            DB::commit();
            return $lead;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create lead: ' . $e->getMessage());
            throw new CrmException('Failed to create lead: ' . $e->getMessage());
        }
    }

    /**
     * Update lead status and handle workflow progression
     */
    public function updateLeadStatus(Lead $lead, string $newStatus, ?User $user = null): Lead
    {
        try {
            DB::beginTransaction();

            // Update lead status
            $lead = $this->leadManagementService->updateStatus($lead, $newStatus);

            // Handle workflow progression
            if ($lead->workflow) {
                $this->workflowService->handleStatusChange($lead, $newStatus);
            }

            // Create status change note
            $this->leadManagementService->createNote($lead, [
                'content' => "Status changed to {$newStatus}",
                'type' => LeadNote::TYPE_STATUS_CHANGE,
                'metadata' => [
                    'old_status' => $lead->getOriginal('status'),
                    'new_status' => $newStatus
                ]
            ], $user);

            // Check and create follow-up tasks
            $this->workflowService->createFollowUpTasks($lead, $newStatus);

            // Notify relevant users
            $this->notificationService->sendLeadStatusChangeNotification($lead);

            DB::commit();
            return $lead;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update lead status: ' . $e->getMessage());
            throw new CrmException('Failed to update lead status: ' . $e->getMessage());
        }
    }

    /**
     * Record an interaction with a lead
     */
    public function recordInteraction(Lead $lead, array $data, User $user): LeadInteraction
    {
        try {
            DB::beginTransaction();

            // Create the interaction
            $interaction = $this->leadManagementService->createInteraction($lead, $data, $user);

            // Update last contacted timestamp
            $this->leadManagementService->updateLastContacted($lead);

            // Create interaction note
            $this->leadManagementService->createNote($lead, [
                'content' => "Interaction recorded: {$data['type']}",
                'type' => LeadNote::TYPE_INTERACTION,
                'metadata' => [
                    'interaction_id' => $interaction->id,
                    'interaction_type' => $data['type']
                ]
            ], $user);

            // Check for workflow automations
            if ($lead->workflow) {
                $this->workflowService->handleInteraction($lead, $interaction);
            }

            // Create follow-up tasks if needed
            if (isset($data['create_follow_up']) && $data['create_follow_up']) {
                $this->leadManagementService->createTask($lead, [
                    'type' => LeadTask::TYPE_FOLLOW_UP,
                    'title' => "Follow up after {$data['type']}",
                    'description' => "Follow up on the {$data['type']} interaction",
                    'due_date' => now()->addDays(2),
                    'priority' => LeadTask::PRIORITY_MEDIUM
                ]);
            }

            DB::commit();
            return $interaction;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to record interaction: ' . $e->getMessage());
            throw new CrmException('Failed to record interaction: ' . $e->getMessage());
        }
    }

    /**
     * Convert a lead to a customer
     */
    public function convertLead(Lead $lead, array $data, User $user): Lead
    {
        try {
            DB::beginTransaction();

            // Update lead status to converted
            $lead = $this->leadManagementService->updateStatus($lead, Lead::STATUS_CONVERTED);

            // Create conversion note
            $this->leadManagementService->createNote($lead, [
                'content' => "Lead converted to customer",
                'type' => LeadNote::TYPE_STATUS_CHANGE,
                'metadata' => [
                    'conversion_data' => $data
                ]
            ], $user);

            // Handle workflow completion
            if ($lead->workflow) {
                $this->workflowService->handleConversion($lead, $data);
            }

            // Create post-conversion tasks
            $this->leadManagementService->createTask($lead, [
                'type' => LeadTask::TYPE_WELCOME,
                'title' => 'Welcome new customer',
                'description' => 'Send welcome message and onboarding information',
                'due_date' => now()->addDay(),
                'priority' => LeadTask::PRIORITY_HIGH
            ]);

            // Notify relevant users
            $this->notificationService->sendLeadConversionNotification($lead);

            DB::commit();
            return $lead;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to convert lead: ' . $e->getMessage());
            throw new CrmException('Failed to convert lead: ' . $e->getMessage());
        }
    }

    /**
     * Get lead statistics for a business
     */
    public function getLeadStatistics(Business $business, array $filters = []): array
    {
        return [
            'total_leads' => $this->leadManagementService->countLeads($business, $filters),
            'leads_by_status' => $this->leadManagementService->countLeadsByStatus($business, $filters),
            'conversion_rate' => $this->leadManagementService->calculateConversionRate($business, $filters),
            'average_time_to_convert' => $this->leadManagementService->calculateAverageTimeToConvert($business, $filters),
            'leads_by_source' => $this->leadManagementService->countLeadsBySource($business, $filters),
            'recent_activities' => $this->leadManagementService->getRecentActivities($business, $filters)
        ];
    }

    /**
     * Get workflow statistics
     */
    public function getWorkflowStatistics(CrmWorkflow $workflow): array
    {
        return [
            'total_leads' => $this->workflowService->countLeadsInWorkflow($workflow),
            'leads_by_stage' => $this->workflowService->countLeadsByStage($workflow),
            'average_time_in_stage' => $this->workflowService->calculateAverageTimeInStage($workflow),
            'conversion_rate' => $this->workflowService->calculateWorkflowConversionRate($workflow),
            'bottleneck_stages' => $this->workflowService->identifyBottleneckStages($workflow)
        ];
    }
} 