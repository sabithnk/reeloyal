<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmWorkflow extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'industry_category',
        'stages',
        'automations',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'stages' => 'array',
        'automations' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * Get all leads using this workflow
     */
    public function leads()
    {
        return $this->hasMany(Lead::class, 'workflow_id');
    }

    /**
     * Get all businesses using this workflow
     */
    public function businesses()
    {
        return $this->hasMany(Business::class, 'crm_workflow_id');
    }

    /**
     * Scope a query to only include active workflows
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include default workflows
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Get the next valid stages for a given stage
     */
    public function getNextStages(string $currentStage): array
    {
        $stages = collect($this->stages);
        $currentIndex = $stages->search(function ($stage) use ($currentStage) {
            return $stage['code'] === $currentStage;
        });

        if ($currentIndex === false) {
            return [];
        }

        return $stages->slice($currentIndex + 1)->pluck('code')->toArray();
    }

    /**
     * Check if a stage transition is valid
     */
    public function isValidTransition(string $fromStage, string $toStage): bool
    {
        $nextStages = $this->getNextStages($fromStage);
        return in_array($toStage, $nextStages);
    }

    /**
     * Get mandatory fields for a stage
     */
    public function getMandatoryFields(string $stage): array
    {
        $stageConfig = collect($this->stages)->first(function ($stageConfig) use ($stage) {
            return $stageConfig['code'] === $stage;
        });

        return $stageConfig['mandatory_fields'] ?? [];
    }

    /**
     * Get mandatory tasks for a stage
     */
    public function getMandatoryTasks(string $stage): array
    {
        $stageConfig = collect($this->stages)->first(function ($stageConfig) use ($stage) {
            return $stageConfig['code'] === $stage;
        });

        return $stageConfig['mandatory_tasks'] ?? [];
    }

    /**
     * Get automations for a stage
     */
    public function getStageAutomations(string $stage): array
    {
        return collect($this->automations)
            ->filter(function ($automation) use ($stage) {
                return $automation['trigger_stage'] === $stage;
            })
            ->values()
            ->toArray();
    }

    /**
     * Check if all mandatory fields are completed for a stage
     */
    public function areMandatoryFieldsCompleted(Lead $lead, string $stage): bool
    {
        $mandatoryFields = $this->getMandatoryFields($stage);
        
        foreach ($mandatoryFields as $field) {
            if (empty($lead->{$field})) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if all mandatory tasks are completed for a stage
     */
    public function areMandatoryTasksCompleted(Lead $lead, string $stage): bool
    {
        $mandatoryTasks = $this->getMandatoryTasks($stage);
        
        foreach ($mandatoryTasks as $taskType) {
            $hasCompletedTask = $lead->tasks()
                ->where('type', $taskType)
                ->where('is_completed', true)
                ->exists();

            if (!$hasCompletedTask) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if a lead can progress to a stage
     */
    public function canProgressToStage(Lead $lead, string $stage): bool
    {
        return $this->isValidTransition($lead->status, $stage) &&
            $this->areMandatoryFieldsCompleted($lead, $lead->status) &&
            $this->areMandatoryTasksCompleted($lead, $lead->status);
    }

    /**
     * Get the initial stage of the workflow
     */
    public function getInitialStage(): string
    {
        return $this->stages[0]['code'] ?? Lead::STATUS_NEW;
    }

    /**
     * Get the final stages of the workflow
     */
    public function getFinalStages(): array
    {
        return collect($this->stages)
            ->filter(function ($stage) {
                return $stage['is_final'] ?? false;
            })
            ->pluck('code')
            ->toArray();
    }
} 