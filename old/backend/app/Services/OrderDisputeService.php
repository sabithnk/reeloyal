<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderRefund;
use App\Models\WalletTransaction;
use App\Services\WalletOperationService;
use App\Services\ReferralService;
use App\Services\GamificationService;
use App\Events\OrderDisputeCreated;
use App\Events\OrderDisputeResolved;
use App\Events\OrderRefundProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class OrderDisputeService extends BaseService
{
    protected $walletOperationService;
    protected $referralService;
    protected $gamificationService;

    public function __construct(
        WalletOperationService $walletOperationService,
        ReferralService $referralService,
        GamificationService $gamificationService
    ) {
        $this->walletOperationService = $walletOperationService;
        $this->referralService = $referralService;
        $this->gamificationService = $gamificationService;
    }

    /**
     * Create a new dispute
     */
    public function createDispute($orderId, array $data)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            
            // Validate dispute eligibility
            $this->validateDisputeEligibility($order);

            // Create dispute
            $dispute = OrderDispute::create([
                'order_id' => $orderId,
                'customer_id' => auth()->id(),
                'reason' => $data['reason'],
                'description' => $data['description'],
                'status' => 'pending_vendor_review',
                'created_by' => auth()->id()
            ]);

            // Attach any supporting documents
            if (!empty($data['attachments'])) {
                foreach ($data['attachments'] as $attachment) {
                    $dispute->attachments()->create([
                        'file_path' => $attachment['path'],
                        'file_type' => $attachment['type'],
                        'created_by' => auth()->id()
                    ]);
                }
            }

            // Notify vendor
            event(new DisputeCreated($dispute));

            DB::commit();

            return $dispute;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating dispute: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process a refund for a dispute
     */
    public function processRefund($disputeId, array $data)
    {
        try {
            DB::beginTransaction();

            $dispute = OrderDispute::findOrFail($disputeId);
            $order = $dispute->order;

            // Validate refund eligibility
            $this->validateRefundEligibility($order);

            // Process payment refund
            $refundResult = $this->processPaymentRefund($order, $data['amount']);

            // Create refund record
            $refund = OrderRefund::create([
                'order_id' => $order->id,
                'dispute_id' => $dispute->id,
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'status' => 'completed',
                'payment_refund_id' => $refundResult['refund_id'],
                'created_by' => auth()->id()
            ]);

            // Handle loyalty points adjustment
            $this->handleLoyaltyPointsAdjustment($order);

            // Update dispute status
            $dispute->status = 'resolved';
            $dispute->resolution_type = 'refund';
            $dispute->resolution_notes = $data['reason'];
            $dispute->resolved_at = now();
            $dispute->resolved_by = auth()->id();
            $dispute->save();

            // Notify customer
            event(new DisputeResolved($dispute));

            DB::commit();

            return $refund;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error processing refund: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Resolve a dispute
     */
    public function resolveDispute($disputeId, array $data)
    {
        try {
            DB::beginTransaction();

            $dispute = OrderDispute::findOrFail($disputeId);

            // Validate resolution action
            if (!in_array($data['action'], ['resolved', 'escalate_to_admin'])) {
                throw new Exception('Invalid resolution action');
            }

            if ($data['action'] === 'resolved') {
                // Update dispute status
                $dispute->status = 'resolved';
                $dispute->resolution_type = $data['resolution_type'] ?? 'other';
                $dispute->resolution_notes = $data['notes'];
                $dispute->resolved_at = now();
                $dispute->resolved_by = auth()->id();
                $dispute->save();

                // Notify customer
                event(new DisputeResolved($dispute));
            } else {
                // Escalate to admin
                $dispute->status = 'pending_admin_review';
                $dispute->escalation_notes = $data['notes'];
                $dispute->escalated_at = now();
                $dispute->escalated_by = auth()->id();
                $dispute->save();

                // Notify admin
                event(new DisputeEscalated($dispute));
            }

            DB::commit();

            return $dispute;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error resolving dispute: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get dispute details
     */
    public function getDispute($disputeId)
    {
        return OrderDispute::with(['order', 'attachments', 'refund'])
            ->findOrFail($disputeId);
    }

    /**
     * Get disputes for an order
     */
    public function getOrderDisputes($orderId)
    {
        return OrderDispute::with(['attachments', 'refund'])
            ->where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get disputes for current user
     */
    public function getUserDisputes()
    {
        return OrderDispute::with(['order', 'attachments', 'refund'])
            ->where('customer_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    /**
     * Get disputes for a business
     */
    public function getBusinessDisputes($businessId)
    {
        return OrderDispute::with(['order', 'attachments', 'refund'])
            ->whereHas('order', function ($q) use ($businessId) {
                $q->where('business_id', $businessId);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    /**
     * Validate dispute eligibility
     */
    protected function validateDisputeEligibility(Order $order)
    {
        // Check if order exists and belongs to user
        if ($order->customer_id !== auth()->id()) {
            throw new Exception('Unauthorized to dispute this order');
        }

        // Check if order is in a disputable state
        if (!in_array($order->status, ['completed', 'delivered'])) {
            throw new Exception('Order is not in a disputable state');
        }

        // Check if dispute window is still open
        $disputeWindow = config('marketplace.dispute.window_hours');
        if (now()->diffInHours($order->created_at) > $disputeWindow) {
            throw new Exception('Dispute window has expired');
        }

        // Check if dispute already exists
        if ($order->disputes()->exists()) {
            throw new Exception('A dispute already exists for this order');
        }
    }

    /**
     * Validate refund eligibility
     */
    protected function validateRefundEligibility(Order $order)
    {
        // Check if order exists and belongs to user
        if ($order->customer_id !== auth()->id()) {
            throw new Exception('Unauthorized to refund this order');
        }

        // Check if order is in a refundable state
        if (!in_array($order->status, ['completed', 'delivered', 'disputed'])) {
            throw new Exception('Order is not in a refundable state');
        }

        // Check if refund window is still open
        $refundWindow = config('marketplace.refund.window_hours');
        if (now()->diffInHours($order->created_at) > $refundWindow) {
            throw new Exception('Refund window has expired');
        }
    }

    /**
     * Process payment refund
     */
    protected function processPaymentRefund(Order $order, $amount)
    {
        // Implementation depends on payment gateway
        return [
            'refund_id' => 'ref_' . uniqid(),
            'status' => 'success'
        ];
    }

    /**
     * Handle loyalty points adjustment
     */
    protected function handleLoyaltyPointsAdjustment(Order $order)
    {
        // Debit points earned from the order
        $this->walletOperationService->debit(
            $order->customer->wallet_id,
            $order->points_earned,
            'Order refund adjustment',
            WalletTransaction::TYPE_REFUND_ADJUSTMENT
        );
    }

    /**
     * Handle referral rewards adjustment
     */
    protected function handleReferralRewardsAdjustment(Order $order)
    {
        // Reverse referral rewards
        $this->referralService->reverseTransactionCommission(
            $order->customer_id,
            $order->business_id,
            $order->total_amount,
            $order->commission_amount
        );
    }

    /**
     * Handle gamification adjustments
     */
    protected function handleGamificationAdjustments(Order $order)
    {
        // Reverse gamification rewards
        $this->gamificationService->reversePurchaseGamification(
            $order->customer_id,
            $order->id,
            $order->total_amount,
            $order->business_id
        );
    }
} 