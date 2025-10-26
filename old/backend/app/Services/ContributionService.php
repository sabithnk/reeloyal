<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Member;
use App\Models\Chapter;
use App\Models\ContributionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ContributionService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $contribution = Contribution::create($data);

            // Notify member about the contribution
            $this->notifyMember($contribution);

            return $contribution;
        });
    }

    public function update(Contribution $contribution, array $data)
    {
        return DB::transaction(function () use ($contribution, $data) {
            $contribution->update($data);

            // Notify member about the update
            $this->notifyMember($contribution, 'updated');

            return $contribution;
        });
    }

    public function delete(Contribution $contribution)
    {
        return DB::transaction(function () use ($contribution) {
            if ($contribution->receipt) {
                $contribution->receipt->deleteFile();
                $contribution->receipt->delete();
            }

            $contribution->delete();

            // Notify member about the deletion
            $this->notifyMember($contribution, 'deleted');
        });
    }

    public function markAsCompleted(Contribution $contribution)
    {
        if ($contribution->isCompleted()) {
            throw new \Exception('Contribution is already completed');
        }

        return DB::transaction(function () use ($contribution) {
            $contribution->markAsCompleted();

            // Notify member about completion
            $this->notifyMember($contribution, 'completed');

            return $contribution;
        });
    }

    public function markAsFailed(Contribution $contribution)
    {
        if ($contribution->isFailed()) {
            throw new \Exception('Contribution is already failed');
        }

        return DB::transaction(function () use ($contribution) {
            $contribution->markAsFailed();

            // Notify member about failure
            $this->notifyMember($contribution, 'failed');

            return $contribution;
        });
    }

    public function refund(Contribution $contribution)
    {
        if (!$contribution->canBeRefunded()) {
            throw new \Exception('Contribution cannot be refunded');
        }

        return DB::transaction(function () use ($contribution) {
            $contribution->refund();

            // Notify member about refund
            $this->notifyMember($contribution, 'refunded');

            return $contribution;
        });
    }

    public function uploadReceipt(Contribution $contribution, $file)
    {
        if ($contribution->receipt) {
            $contribution->receipt->deleteFile();
            $contribution->receipt->delete();
        }

        $path = $file->store('contribution-receipts');

        return $contribution->receipt()->create([
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id()
        ]);
    }

    public function getPendingContributions(Chapter $chapter)
    {
        return $chapter->contributions()
            ->where('status', 'pending')
            ->with(['member', 'contributionType'])
            ->latest()
            ->get();
    }

    public function getCompletedContributions(Chapter $chapter)
    {
        return $chapter->contributions()
            ->where('status', 'completed')
            ->with(['member', 'contributionType'])
            ->latest()
            ->get();
    }

    public function getFailedContributions(Chapter $chapter)
    {
        return $chapter->contributions()
            ->where('status', 'failed')
            ->with(['member', 'contributionType'])
            ->latest()
            ->get();
    }

    public function getRefundedContributions(Chapter $chapter)
    {
        return $chapter->contributions()
            ->where('status', 'refunded')
            ->with(['member', 'contributionType'])
            ->latest()
            ->get();
    }

    public function getContributionStats(Chapter $chapter)
    {
        $stats = [
            'total_contributions' => $chapter->contributions()->count(),
            'total_amount' => $chapter->contributions()->sum('amount'),
            'pending_contributions' => $chapter->contributions()->where('status', 'pending')->count(),
            'completed_contributions' => $chapter->contributions()->where('status', 'completed')->count(),
            'failed_contributions' => $chapter->contributions()->where('status', 'failed')->count(),
            'refunded_contributions' => $chapter->contributions()->where('status', 'refunded')->count(),
            'by_type' => $this->getStatsByType($chapter),
            'by_payment_method' => $this->getStatsByPaymentMethod($chapter),
            'monthly_trends' => $this->getMonthlyTrends($chapter),
            'yearly_totals' => $this->getYearlyTotals($chapter)
        ];

        return $stats;
    }

    protected function getStatsByType(Chapter $chapter)
    {
        return $chapter->contributions()
            ->select('type', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total_amount'))
            ->groupBy('type')
            ->get();
    }

    protected function getStatsByPaymentMethod(Chapter $chapter)
    {
        return $chapter->contributions()
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total_amount'))
            ->groupBy('payment_method')
            ->get();
    }

    protected function getMonthlyTrends(Chapter $chapter)
    {
        return $chapter->contributions()
            ->select(
                DB::raw('DATE_FORMAT(payment_date, "%Y-%m") as month'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    protected function getYearlyTotals(Chapter $chapter)
    {
        return $chapter->contributions()
            ->select(
                DB::raw('YEAR(payment_date) as year'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('year')
            ->orderBy('year')
            ->get();
    }

    protected function notifyMember(Contribution $contribution, $action = 'created')
    {
        // Implement notification logic here
        // This could be email, SMS, in-app notification, etc.
    }

    public function searchContributions(Chapter $chapter, string $query)
    {
        return Contribution::where('chapter_id', $chapter->id)
            ->where(function ($q) use ($query) {
                $q->whereHas('member', function ($q) use ($query) {
                    $q->where('first_name', 'like', "%{$query}%")
                        ->orWhere('last_name', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%");
                })
                ->orWhere('payment_reference', 'like', "%{$query}%")
                ->orWhere('notes', 'like', "%{$query}%");
            })
            ->with(['member', 'creator', 'updater'])
            ->latest()
            ->get();
    }

    public function getContributionTypes()
    {
        return [
            ['value' => 'membership', 'label' => 'Membership Fee'],
            ['value' => 'event', 'label' => 'Event Fee'],
            ['value' => 'donation', 'label' => 'Donation'],
            ['value' => 'sponsorship', 'label' => 'Sponsorship'],
            ['value' => 'other', 'label' => 'Other']
        ];
    }

    public function getPaymentMethods()
    {
        return [
            ['value' => 'cash', 'label' => 'Cash'],
            ['value' => 'bank_transfer', 'label' => 'Bank Transfer'],
            ['value' => 'credit_card', 'label' => 'Credit Card'],
            ['value' => 'check', 'label' => 'Check'],
            ['value' => 'other', 'label' => 'Other']
        ];
    }

    public function getContributionStatuses()
    {
        return [
            ['value' => 'pending', 'label' => 'Pending'],
            ['value' => 'completed', 'label' => 'Completed'],
            ['value' => 'failed', 'label' => 'Failed'],
            ['value' => 'refunded', 'label' => 'Refunded']
        ];
    }
} 