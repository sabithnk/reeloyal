<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\RecurringContribution;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecurringContributionService
{
    protected $contributionService;

    public function __construct(ContributionService $contributionService)
    {
        $this->contributionService = $contributionService;
    }

    public function processRecurringContributions()
    {
        $recurringContributions = RecurringContribution::where('status', 'active')
            ->where('next_processing_date', '<=', now())
            ->get();

        foreach ($recurringContributions as $recurringContribution) {
            try {
                $this->processRecurringContribution($recurringContribution);
            } catch (\Exception $e) {
                Log::error('Failed to process recurring contribution: ' . $e->getMessage(), [
                    'recurring_contribution_id' => $recurringContribution->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    protected function processRecurringContribution(RecurringContribution $recurringContribution)
    {
        if (!$recurringContribution->canBeProcessed()) {
            return;
        }

        DB::transaction(function () use ($recurringContribution) {
            // Create new contribution
            $contribution = $this->contributionService->create([
                'member_id' => $recurringContribution->member_id,
                'type' => $recurringContribution->contributionType->name,
                'amount' => $recurringContribution->amount,
                'payment_method' => $recurringContribution->payment_method,
                'payment_date' => now(),
                'description' => $recurringContribution->description,
                'is_recurring' => true,
                'recurring_frequency' => $recurringContribution->frequency,
                'recurring_end_date' => $recurringContribution->end_date,
                'is_tax_deductible' => $recurringContribution->is_tax_deductible,
                'tax_deduction_amount' => $recurringContribution->tax_deduction_amount,
                'is_anonymous' => $recurringContribution->is_anonymous,
                'is_public' => $recurringContribution->is_public,
                'recurring_contribution_id' => $recurringContribution->id
            ]);

            // Update recurring contribution
            $recurringContribution->update([
                'last_processed_at' => now(),
                'next_processing_date' => $recurringContribution->calculateNextProcessingDate()
            ]);

            // Check if recurring contribution should be cancelled
            if ($this->shouldCancelRecurringContribution($recurringContribution)) {
                $recurringContribution->cancel();
            }
        });
    }

    protected function shouldCancelRecurringContribution(RecurringContribution $recurringContribution)
    {
        if ($recurringContribution->end_date && $recurringContribution->end_date->isPast()) {
            return true;
        }

        if ($recurringContribution->max_occurrences && 
            $recurringContribution->contributions()->count() >= $recurringContribution->max_occurrences) {
            return true;
        }

        return false;
    }

    public function createRecurringContribution(array $data)
    {
        return DB::transaction(function () use ($data) {
            $recurringContribution = RecurringContribution::create($data);

            // Set initial processing date
            $recurringContribution->update([
                'next_processing_date' => $recurringContribution->start_date
            ]);

            // Create first contribution if start date is today
            if ($recurringContribution->start_date->isToday()) {
                $this->processRecurringContribution($recurringContribution);
            }

            return $recurringContribution;
        });
    }

    public function updateRecurringContribution(RecurringContribution $recurringContribution, array $data)
    {
        return DB::transaction(function () use ($recurringContribution, $data) {
            $recurringContribution->update($data);

            // Recalculate next processing date if needed
            if (isset($data['frequency']) || isset($data['last_processed_at'])) {
                $recurringContribution->update([
                    'next_processing_date' => $recurringContribution->calculateNextProcessingDate()
                ]);
            }

            return $recurringContribution;
        });
    }

    public function getRecurringContributionStats(RecurringContribution $recurringContribution)
    {
        return [
            'total_contributions' => $recurringContribution->contributions()->count(),
            'total_amount' => $recurringContribution->contributions()->sum('amount'),
            'last_contribution' => $recurringContribution->contributions()->latest()->first(),
            'next_contribution' => $recurringContribution->next_processing_date,
            'remaining_occurrences' => $recurringContribution->max_occurrences 
                ? $recurringContribution->max_occurrences - $recurringContribution->contributions()->count()
                : null,
            'days_until_next' => $recurringContribution->next_processing_date 
                ? now()->diffInDays($recurringContribution->next_processing_date)
                : null
        ];
    }
} 