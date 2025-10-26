<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentPaymentService
{
    protected $paymentService;
    protected $walletOperationService;
    protected $loyaltyService;

    public function __construct(
        PaymentService $paymentService,
        WalletOperationService $walletOperationService,
        LoyaltyService $loyaltyService
    ) {
        $this->paymentService = $paymentService;
        $this->walletOperationService = $walletOperationService;
        $this->loyaltyService = $loyaltyService;
    }

    /**
     * Process payment for an appointment
     */
    public function processPayment(Appointment $appointment, array $paymentData): bool
    {
        return DB::transaction(function () use ($appointment, $paymentData) {
            try {
                switch ($paymentData['payment_method']) {
                    case 'loyalty_points':
                        return $this->processLoyaltyPayment($appointment, $paymentData);
                    case 'p2p':
                        return $this->processP2PPayment($appointment);
                    default:
                        return $this->processGatewayPayment($appointment, $paymentData);
                }
            } catch (\Exception $e) {
                Log::error('Payment processing failed: ' . $e->getMessage());
                throw $e;
            }
        });
    }

    /**
     * Process payment using loyalty points
     */
    protected function processLoyaltyPayment(Appointment $appointment, array $paymentData): bool
    {
        // Check if user has sufficient points
        $userPoints = $this->loyaltyService->getUserPoints($appointment->user_id);
        if ($userPoints < $appointment->payment_amount) {
            throw new \Exception('Insufficient loyalty points');
        }

        // Debit points from user's wallet
        $this->walletOperationService->debit(
            $appointment->user_id,
            $appointment->payment_amount,
            'Appointment payment',
            [
                'appointment_id' => $appointment->id,
                'business_id' => $appointment->business_id
            ]
        );

        // Update appointment payment status
        $appointment->update([
            'payment_status' => Appointment::PAYMENT_STATUS_PAID,
            'payment_method' => 'loyalty_points'
        ]);

        return true;
    }

    /**
     * Process P2P payment
     */
    protected function processP2PPayment(Appointment $appointment): bool
    {
        // For P2P, we just mark the appointment as pending P2P payment
        $appointment->update([
            'payment_status' => Appointment::PAYMENT_STATUS_PENDING_P2P,
            'payment_method' => 'p2p'
        ]);

        return true;
    }

    /**
     * Process payment through payment gateway
     */
    protected function processGatewayPayment(Appointment $appointment, array $paymentData): bool
    {
        // Process payment through payment gateway
        $paymentResult = $this->paymentService->processPayment([
            'amount' => $appointment->payment_amount,
            'currency' => 'USD',
            'payment_method' => $paymentData['payment_method'],
            'payment_details' => $paymentData['payment_details'] ?? [],
            'appointment_id' => $appointment->id,
            'business_id' => $appointment->business_id,
            'user_id' => $appointment->user_id
        ]);

        if ($paymentResult['success']) {
            $appointment->update([
                'payment_status' => Appointment::PAYMENT_STATUS_PAID,
                'payment_method' => $paymentData['payment_method'],
                'payment_transaction_id' => $paymentResult['transaction_id']
            ]);
            return true;
        }

        throw new \Exception('Payment gateway processing failed: ' . ($paymentResult['message'] ?? 'Unknown error'));
    }

    /**
     * Process refund for an appointment
     */
    public function processRefund(Appointment $appointment, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($appointment, $reason) {
            try {
                switch ($appointment->payment_method) {
                    case 'loyalty_points':
                        return $this->processLoyaltyRefund($appointment, $reason);
                    case 'p2p':
                        return $this->processP2PRefund($appointment, $reason);
                    default:
                        return $this->processGatewayRefund($appointment, $reason);
                }
            } catch (\Exception $e) {
                Log::error('Refund processing failed: ' . $e->getMessage());
                throw $e;
            }
        });
    }

    /**
     * Process refund for loyalty points payment
     */
    protected function processLoyaltyRefund(Appointment $appointment, ?string $reason): bool
    {
        // Credit points back to user's wallet
        $this->walletOperationService->credit(
            $appointment->user_id,
            $appointment->payment_amount,
            'Appointment refund',
            [
                'appointment_id' => $appointment->id,
                'business_id' => $appointment->business_id,
                'reason' => $reason
            ]
        );

        // Update appointment payment status
        $appointment->update([
            'payment_status' => Appointment::PAYMENT_STATUS_REFUNDED
        ]);

        return true;
    }

    /**
     * Process refund for P2P payment
     */
    protected function processP2PRefund(Appointment $appointment, ?string $reason): bool
    {
        // For P2P, we just mark the appointment as refunded
        $appointment->update([
            'payment_status' => Appointment::PAYMENT_STATUS_REFUNDED
        ]);

        return true;
    }

    /**
     * Process refund through payment gateway
     */
    protected function processGatewayRefund(Appointment $appointment, ?string $reason): bool
    {
        // Process refund through payment gateway
        $refundResult = $this->paymentService->processRefund([
            'amount' => $appointment->payment_amount,
            'currency' => 'USD',
            'payment_method' => $appointment->payment_method,
            'transaction_id' => $appointment->payment_transaction_id,
            'appointment_id' => $appointment->id,
            'business_id' => $appointment->business_id,
            'user_id' => $appointment->user_id,
            'reason' => $reason
        ]);

        if ($refundResult['success']) {
            $appointment->update([
                'payment_status' => Appointment::PAYMENT_STATUS_REFUNDED
            ]);
            return true;
        }

        throw new \Exception('Payment gateway refund failed: ' . ($refundResult['message'] ?? 'Unknown error'));
    }

    /**
     * Confirm P2P payment
     */
    public function confirmP2PPayment(Appointment $appointment): bool
    {
        if ($appointment->payment_method !== 'p2p' || 
            $appointment->payment_status !== Appointment::PAYMENT_STATUS_PENDING_P2P) {
            throw new \Exception('Invalid payment method or status for P2P confirmation');
        }

        $appointment->update([
            'payment_status' => Appointment::PAYMENT_STATUS_PAID
        ]);

        return true;
    }

    /**
     * Get payment methods available for a business
     */
    public function getAvailablePaymentMethods(Business $business): array
    {
        $methods = ['p2p']; // P2P is always available

        // Add loyalty points if enabled for the business
        if ($business->loyalty_program_enabled) {
            $methods[] = 'loyalty_points';
        }

        // Add payment gateway methods
        $methods = array_merge($methods, $this->paymentService->getAvailablePaymentMethods());

        return $methods;
    }

    /**
     * Get payment methods available for a user
     */
    public function getAvailablePaymentMethodsForUser(User $user, Business $business): array
    {
        $methods = $this->getAvailablePaymentMethods($business);

        // Filter out loyalty points if user doesn't have enough points
        if (in_array('loyalty_points', $methods)) {
            $userPoints = $this->loyaltyService->getUserPoints($user->id);
            if ($userPoints <= 0) {
                $methods = array_diff($methods, ['loyalty_points']);
            }
        }

        return $methods;
    }
} 