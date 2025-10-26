<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\CrmWorkflow;
use App\Models\LeadTask;
use App\Models\LeadNote;
use App\Models\Business;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class WorkflowService
{
    /**
     * Get default workflow for an industry category
     */
    public function getDefaultWorkflow(string $industryCategory): CrmWorkflow
    {
        return CrmWorkflow::where('industry_category', $industryCategory)
            ->where('is_default', true)
            ->where('is_active', true)
            ->firstOrFail();
    }

    /**
     * Assign a workflow to a lead
     */
    public function assignWorkflow(Lead $lead, CrmWorkflow $workflow): void
    {
        $lead->workflow()->associate($workflow);
        $lead->save();

        // Create initial tasks based on workflow
        $this->createInitialTasks($lead, $workflow);
    }

    /**
     * Handle lead status change
     */
    public function handleStatusChange(Lead $lead, string $newStatus): void
    {
        $workflow = $lead->workflow;
        if (!$workflow) {
            return;
        }

        // Check if status change triggers any automations
        $automations = $this->getStageAutomations($workflow, $newStatus);
        foreach ($automations as $automation) {
            $this->executeAutomation($lead, $automation);
        }

        // Update workflow stage if needed
        $this->updateWorkflowStage($lead, $newStatus);
    }

    /**
     * Handle lead interaction
     */
    public function handleInteraction(Lead $lead, LeadInteraction $interaction): void
    {
        $workflow = $lead->workflow;
        if (!$workflow) {
            return;
        }

        // Check if interaction triggers any automations
        $automations = $this->getInteractionAutomations($workflow, $interaction->type);
        foreach ($automations as $automation) {
            $this->executeAutomation($lead, $automation);
        }
    }

    /**
     * Handle lead conversion
     */
    public function handleConversion(Lead $lead, array $data): void
    {
        $workflow = $lead->workflow;
        if (!$workflow) {
            return;
        }

        // Update lead with conversion data
        $lead->converted_at = now();
        $lead->save();

        // Execute conversion automations
        $automations = $this->getConversionAutomations($workflow);
        foreach ($automations as $automation) {
            $this->executeAutomation($lead, $automation);
        }
    }

    /**
     * Create follow-up tasks based on status
     */
    public function createFollowUpTasks(Lead $lead, string $status): void
    {
        $workflow = $lead->workflow;
        if (!$workflow) {
            return;
        }

        $stage = $this->getStage($workflow, $status);
        if (!$stage || !isset($stage['mandatory_tasks'])) {
            return;
        }

        foreach ($stage['mandatory_tasks'] as $task) {
            if (!$this->hasTask($lead, $task['type'])) {
                LeadTask::create([
                    'lead_id' => $lead->id,
                    'assigned_to_user_id' => $lead->assigned_to_user_id,
                    'type' => $task['type'],
                    'title' => $task['title'],
                    'description' => $task['description'] ?? null,
                    'due_date' => $this->calculateDueDate($task),
                    'priority' => $task['priority'] ?? LeadTask::PRIORITY_MEDIUM
                ]);
            }
        }
    }

    /**
     * Count leads in a workflow
     */
    public function countLeadsInWorkflow(CrmWorkflow $workflow): int
    {
        return Lead::where('workflow_id', $workflow->id)->count();
    }

    /**
     * Count leads by stage in a workflow
     */
    public function countLeadsByStage(CrmWorkflow $workflow): array
    {
        return Lead::where('workflow_id', $workflow->id)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    /**
     * Calculate average time in stage
     */
    public function calculateAverageTimeInStage(CrmWorkflow $workflow): array
    {
        $stages = $workflow->stages;
        $averages = [];

        foreach ($stages as $stage) {
            $leads = Lead::where('workflow_id', $workflow->id)
                ->where('status', $stage['name'])
                ->get();

            if ($leads->isEmpty()) {
                $averages[$stage['name']] = 0;
                continue;
            }

            $totalDays = $leads->sum(function ($lead) use ($stage) {
                $stageNote = $lead->notes()
                    ->where('type', LeadNote::TYPE_STATUS_CHANGE)
                    ->where('metadata->new_status', $stage['name'])
                    ->first();

                if (!$stageNote) {
                    return 0;
                }

                $nextStageNote = $lead->notes()
                    ->where('type', LeadNote::TYPE_STATUS_CHANGE)
                    ->where('created_at', '>', $stageNote->created_at)
                    ->first();

                if (!$nextStageNote) {
                    return Carbon::now()->diffInDays($stageNote->created_at);
                }

                return Carbon::parse($nextStageNote->created_at)
                    ->diffInDays($stageNote->created_at);
            });

            $averages[$stage['name']] = (int) ($totalDays / $leads->count());
        }

        return $averages;
    }

    /**
     * Calculate workflow conversion rate
     */
    public function calculateWorkflowConversionRate(CrmWorkflow $workflow): float
    {
        $totalLeads = $this->countLeadsInWorkflow($workflow);
        if ($totalLeads === 0) {
            return 0;
        }

        $convertedLeads = Lead::where('workflow_id', $workflow->id)
            ->where('status', Lead::STATUS_CONVERTED)
            ->count();

        return ($convertedLeads / $totalLeads) * 100;
    }

    /**
     * Identify bottleneck stages
     */
    public function identifyBottleneckStages(CrmWorkflow $workflow): array
    {
        $stageAverages = $this->calculateAverageTimeInStage($workflow);
        $bottlenecks = [];

        foreach ($stageAverages as $stage => $average) {
            if ($average > 7) { // Consider stages taking more than 7 days as bottlenecks
                $bottlenecks[] = [
                    'stage' => $stage,
                    'average_days' => $average
                ];
            }
        }

        return $bottlenecks;
    }

    /**
     * Get stage automations
     */
    protected function getStageAutomations(CrmWorkflow $workflow, string $stage): array
    {
        if (!isset($workflow->automations['stage_triggers'][$stage])) {
            return [];
        }

        return $workflow->automations['stage_triggers'][$stage];
    }

    /**
     * Get interaction automations
     */
    protected function getInteractionAutomations(CrmWorkflow $workflow, string $interactionType): array
    {
        if (!isset($workflow->automations['interaction_triggers'][$interactionType])) {
            return [];
        }

        return $workflow->automations['interaction_triggers'][$interactionType];
    }

    /**
     * Get conversion automations
     */
    protected function getConversionAutomations(CrmWorkflow $workflow): array
    {
        return $workflow->automations['conversion_triggers'] ?? [];
    }

    /**
     * Execute workflow automation
     */
    protected function executeAutomation(Lead $lead, array $automation): void
    {
        switch ($automation['type']) {
            case 'create_task':
                $this->createAutomatedTask($lead, $automation);
                break;
            case 'send_notification':
                $this->sendAutomatedNotification($lead, $automation);
                break;
            case 'update_fields':
                $this->updateAutomatedFields($lead, $automation);
                break;
        }
    }

    /**
     * Create initial tasks for a new lead
     */
    protected function createInitialTasks(Lead $lead, CrmWorkflow $workflow): void
    {
        $initialStage = $this->getInitialStage($workflow);
        if (!$initialStage || !isset($initialStage['mandatory_tasks'])) {
            return;
        }

        foreach ($initialStage['mandatory_tasks'] as $task) {
            LeadTask::create([
                'lead_id' => $lead->id,
                'assigned_to_user_id' => $lead->assigned_to_user_id,
                'type' => $task['type'],
                'title' => $task['title'],
                'description' => $task['description'] ?? null,
                'due_date' => $this->calculateDueDate($task),
                'priority' => $task['priority'] ?? LeadTask::PRIORITY_MEDIUM
            ]);
        }
    }

    /**
     * Get workflow stage
     */
    protected function getStage(CrmWorkflow $workflow, string $stageName): ?array
    {
        foreach ($workflow->stages as $stage) {
            if ($stage['name'] === $stageName) {
                return $stage;
            }
        }
        return null;
    }

    /**
     * Get initial stage of workflow
     */
    protected function getInitialStage(CrmWorkflow $workflow): ?array
    {
        foreach ($workflow->stages as $stage) {
            if (isset($stage['is_initial']) && $stage['is_initial']) {
                return $stage;
            }
        }
        return null;
    }

    /**
     * Check if lead has a specific task type
     */
    protected function hasTask(Lead $lead, string $taskType): bool
    {
        return $lead->tasks()
            ->where('type', $taskType)
            ->where('is_completed', false)
            ->exists();
    }

    /**
     * Calculate task due date
     */
    protected function calculateDueDate(array $task): Carbon
    {
        $dueDate = now();
        
        if (isset($task['due_in_days'])) {
            $dueDate->addDays($task['due_in_days']);
        }
        
        if (isset($task['due_in_hours'])) {
            $dueDate->addHours($task['due_in_hours']);
        }

        return $dueDate;
    }

    /**
     * Create automated task
     */
    protected function createAutomatedTask(Lead $lead, array $automation): void
    {
        LeadTask::create([
            'lead_id' => $lead->id,
            'assigned_to_user_id' => $lead->assigned_to_user_id,
            'type' => $automation['task_type'],
            'title' => $automation['task_title'],
            'description' => $automation['task_description'] ?? null,
            'due_date' => $this->calculateDueDate($automation),
            'priority' => $automation['priority'] ?? LeadTask::PRIORITY_MEDIUM
        ]);
    }

    /**
     * Send automated notification
     */
    protected function sendAutomatedNotification(Lead $lead, array $automation): void
    {
        // Implementation depends on your notification system
        // This is a placeholder for the actual implementation
    }

    /**
     * Update automated fields
     */
    protected function updateAutomatedFields(Lead $lead, array $automation): void
    {
        $updates = [];
        
        if (isset($automation['custom_fields'])) {
            $updates['custom_fields'] = array_merge(
                $lead->custom_fields ?? [],
                $automation['custom_fields']
            );
        }

        if (!empty($updates)) {
            $lead->update($updates);
        }
    }
} 