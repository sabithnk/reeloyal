<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\NetworkingActivity;
use App\Models\NetworkingDispute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class NetworkingActivityService extends BaseService
{
    protected $notificationService;
    protected $storageService;

    public function __construct(
        NotificationService $notificationService,
        StorageService $storageService
    ) {
        $this->notificationService = $notificationService;
        $this->storageService = $storageService;
    }

    /**
     * Log networking referral
     */
    public function logReferral(int $userId, int $chapterId, array $data): NetworkingActivity
    {
        try {
            DB::beginTransaction();

            $activity = NetworkingActivity::create([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'type' => 'referral',
                'referral_name' => $data['referral_name'],
                'referral_business' => $data['referral_business'],
                'referral_contact' => $data['referral_contact'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyReferralLogged($activity);

            DB::commit();
            return $activity;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to log referral: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Log TYFCB (Thank You For Closed Business)
     */
    public function logTYFCB(int $userId, int $chapterId, array $data): NetworkingActivity
    {
        try {
            DB::beginTransaction();

            $activity = NetworkingActivity::create([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'type' => 'tyfcb',
                'referral_name' => $data['referral_name'],
                'referral_business' => $data['referral_business'],
                'business_value' => $data['business_value'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyTYFCBLogged($activity);

            DB::commit();
            return $activity;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to log TYFCB: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Log 121 meeting
     */
    public function logOneToOne(int $userId, int $chapterId, array $data): NetworkingActivity
    {
        try {
            DB::beginTransaction();

            $activity = NetworkingActivity::create([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'type' => '121',
                'meeting_date' => $data['meeting_date'],
                'meeting_location' => $data['meeting_location'],
                'meeting_duration' => $data['meeting_duration'],
                'meeting_outcome' => $data['meeting_outcome'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyOneToOneLogged($activity);

            DB::commit();
            return $activity;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to log 121: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Log visitor brought
     */
    public function logVisitorBrought(int $userId, int $chapterId, array $data): NetworkingActivity
    {
        try {
            DB::beginTransaction();

            $activity = NetworkingActivity::create([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'type' => 'visitor',
                'visitor_name' => $data['visitor_name'],
                'visitor_business' => $data['visitor_business'],
                'visitor_contact' => $data['visitor_contact'],
                'meeting_date' => $data['meeting_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyVisitorBroughtLogged($activity);

            DB::commit();
            return $activity;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to log visitor: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Submit activity dispute
     */
    public function submitDispute(int $userId, int $activityId, array $data): NetworkingDispute
    {
        try {
            DB::beginTransaction();

            $dispute = NetworkingDispute::create([
                'user_id' => $userId,
                'activity_id' => $activityId,
                'reason' => $data['reason'],
                'status' => 'pending',
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyDisputeSubmitted($dispute);

            DB::commit();
            return $dispute;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to submit dispute: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process activity dispute
     */
    public function processDispute(NetworkingDispute $dispute, string $action, ?string $notes = null): bool
    {
        try {
            DB::beginTransaction();

            $dispute->update([
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'processed_at' => now(),
                'processed_by' => auth()->id(),
                'notes' => $notes
            ]);

            if ($action === 'approve') {
                // Update activity status
                $dispute->activity->update([
                    'status' => 'disputed',
                    'dispute_notes' => $notes
                ]);
            }

            // Notify user
            $this->notifyDisputeProcessed($dispute);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process dispute: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get member activity history
     */
    public function getMemberActivityHistory(int $userId, int $chapterId, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        $query = NetworkingActivity::where('user_id', $userId)
            ->where('chapter_id', $chapterId);

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Export member activity history
     */
    public function exportMemberActivityHistory(int $userId, int $chapterId, ?Carbon $startDate = null, ?Carbon $endDate = null): string
    {
        $activities = $this->getMemberActivityHistory($userId, $chapterId, $startDate, $endDate);
        
        // Generate CSV content
        $csv = "Date,Type,Details,Status\n";
        
        foreach ($activities as $activity) {
            $details = $this->formatActivityDetails($activity);
            $csv .= sprintf(
                "%s,%s,%s,%s\n",
                $activity->created_at->format('Y-m-d'),
                $activity->type,
                $details,
                $activity->status
            );
        }

        // Save to temporary file
        $filename = sprintf(
            'activity_history_%s_%s.csv',
            $userId,
            now()->format('YmdHis')
        );
        
        $this->storageService->storeTemporaryFile($filename, $csv);
        
        return $filename;
    }

    /**
     * Format activity details for export
     */
    protected function formatActivityDetails(NetworkingActivity $activity): string
    {
        switch ($activity->type) {
            case 'referral':
                return sprintf(
                    "Referral: %s (%s)",
                    $activity->referral_name,
                    $activity->referral_business
                );
            
            case 'tyfcb':
                return sprintf(
                    "TYFCB: %s (%s) - %s",
                    $activity->referral_name,
                    $activity->referral_business,
                    $activity->business_value
                );
            
            case '121':
                return sprintf(
                    "121 Meeting: %s - %s",
                    $activity->meeting_location,
                    $activity->meeting_outcome
                );
            
            case 'visitor':
                return sprintf(
                    "Visitor: %s (%s)",
                    $activity->visitor_name,
                    $activity->visitor_business
                );
            
            default:
                return '';
        }
    }

    /**
     * Notify referral logged
     */
    protected function notifyReferralLogged(NetworkingActivity $activity): void
    {
        $this->notificationService->send(
            $activity->chapter->leadership->user_id,
            'chapter_referral_logged',
            [
                'member_name' => $activity->user->name,
                'referral_name' => $activity->referral_name,
                'referral_business' => $activity->referral_business
            ]
        );
    }

    /**
     * Notify TYFCB logged
     */
    protected function notifyTYFCBLogged(NetworkingActivity $activity): void
    {
        $this->notificationService->send(
            $activity->chapter->leadership->user_id,
            'chapter_tyfcb_logged',
            [
                'member_name' => $activity->user->name,
                'referral_name' => $activity->referral_name,
                'business_value' => $activity->business_value
            ]
        );
    }

    /**
     * Notify 121 logged
     */
    protected function notifyOneToOneLogged(NetworkingActivity $activity): void
    {
        $this->notificationService->send(
            $activity->chapter->leadership->user_id,
            'chapter_121_logged',
            [
                'member_name' => $activity->user->name,
                'meeting_date' => $activity->meeting_date,
                'meeting_location' => $activity->meeting_location
            ]
        );
    }

    /**
     * Notify visitor brought logged
     */
    protected function notifyVisitorBroughtLogged(NetworkingActivity $activity): void
    {
        $this->notificationService->send(
            $activity->chapter->leadership->user_id,
            'chapter_visitor_brought_logged',
            [
                'member_name' => $activity->user->name,
                'visitor_name' => $activity->visitor_name,
                'meeting_date' => $activity->meeting_date
            ]
        );
    }

    /**
     * Notify dispute submitted
     */
    protected function notifyDisputeSubmitted(NetworkingDispute $dispute): void
    {
        $this->notificationService->send(
            $dispute->activity->chapter->leadership->user_id,
            'chapter_dispute_submitted',
            [
                'member_name' => $dispute->user->name,
                'activity_type' => $dispute->activity->type,
                'reason' => $dispute->reason
            ]
        );
    }

    /**
     * Notify dispute processed
     */
    protected function notifyDisputeProcessed(NetworkingDispute $dispute): void
    {
        $this->notificationService->send(
            $dispute->user_id,
            'chapter_dispute_processed',
            [
                'status' => $dispute->status,
                'notes' => $dispute->notes
            ]
        );
    }
} 