<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentService
{
    protected $paymentService;
    protected $walletOperationService;
    protected $loyaltyService;
    protected $referralService;
    protected $gamificationService;
    protected $notificationService;
    protected $calendarSyncService;
    protected $availabilityService;

    public function __construct(
        PaymentService $paymentService,
        WalletOperationService $walletOperationService,
        LoyaltyService $loyaltyService,
        ReferralService $referralService,
        GamificationService $gamificationService,
        NotificationService $notificationService,
        CalendarSyncService $calendarSyncService,
        AvailabilityService $availabilityService
    ) {
        $this->paymentService = $paymentService;
        $this->walletOperationService = $walletOperationService;
        $this->loyaltyService = $loyaltyService;
        $this->referralService = $referralService;
        $this->gamificationService = $gamificationService;
        $this->notificationService = $notificationService;
        $this->calendarSyncService = $calendarSyncService;
        $this->availabilityService = $availabilityService;
    }

    /**
     * Book a new appointment
     */
    public function bookAppointment(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {
            // Validate service and staff availability
            $service = Service::findOrFail($data['service_id']);
            $staff = isset($data['staff_id']) ? Staff::findOrFail($data['staff_id']) : null;
            
            if (!$this->availabilityService->isSlotAvailable(
                $data['business_id'],
                $service->id,
                $staff?->id,
                $data['date'],
                $data['time']
            )) {
                throw new \Exception('Selected time slot is not available');
            }

            // Calculate appointment times
            $startTime = Carbon::parse($data['date'] . ' ' . $data['time']);
            $endTime = $startTime->copy()->addMinutes($service->duration);

            // Create appointment
            $appointment = Appointment::create([
                'business_id' => $data['business_id'],
                'user_id' => $data['user_id'],
                'service_id' => $service->id,
                'staff_id' => $staff?->id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => Appointment::STATUS_PENDING,
                'payment_status' => $this->determineInitialPaymentStatus($data),
                'payment_method' => $data['payment_method'] ?? null,
                'payment_amount' => $service->price,
                'customer_notes' => $data['customer_notes'] ?? null,
                'business_notes' => $data['business_notes'] ?? null,
            ]);

            // Handle payment
            $this->handlePayment($appointment, $data);

            // Sync with calendars
            $this->calendarSyncService->syncToUserCalendar($appointment);
            $this->calendarSyncService->syncToBusinessCalendar($appointment);

            // Send notifications
            $this->notificationService->sendAppointmentConfirmation($appointment);

            return $appointment;
        });
    }

    /**
     * Update appointment status
     */
    public function updateStatus(Appointment $appointment, string $status, ?string $notes = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $status, $notes) {
            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => $status,
                'business_notes' => $notes
            ]);

            switch ($status) {
                case Appointment::STATUS_CONFIRMED:
                    $this->handleConfirmation($appointment);
                    break;
                case Appointment::STATUS_CANCELLED:
                    $this->handleCancellation($appointment);
                    break;
                case Appointment::STATUS_COMPLETED:
                    $this->handleCompletion($appointment);
                    break;
                case Appointment::STATUS_NO_SHOW:
                    $this->handleNoShow($appointment);
                    break;
            }

            return $appointment;
        });
    }

    /**
     * Reschedule an appointment
     */
    public function rescheduleAppointment(Appointment $appointment, array $newTimes): Appointment
    {
        return DB::transaction(function () use ($appointment, $newTimes) {
            $oldTimes = [
                'start_time' => $appointment->start_time,
                'end_time' => $appointment->end_time
            ];

            // Validate new slot availability
            if (!$this->availabilityService->isSlotAvailable(
                $appointment->business_id,
                $appointment->service_id,
                $appointment->staff_id,
                Carbon::parse($newTimes['start_time'])->format('Y-m-d'),
                Carbon::parse($newTimes['start_time'])->format('H:i:s')
            )) {
                throw new \Exception('Selected time slot is not available');
            }

            // Update appointment times
            $appointment->update([
                'start_time' => $newTimes['start_time'],
                'end_time' => $newTimes['end_time'],
                'status' => Appointment::STATUS_RESCHEDULED
            ]);

            // Update calendar events
            $this->calendarSyncService->updateCalendarEvent($appointment);

            // Send notifications
            $this->notificationService->sendAppointmentRescheduling($appointment, $oldTimes);

            return $appointment;
        });
    }

    /**
     * Determine initial payment status based on payment method
     */
    protected function determineInitialPaymentStatus(array $data): string
    {
        if (isset($data['payment_method'])) {
            switch ($data['payment_method']) {
                case 'loyalty_points':
                    return Appointment::PAYMENT_STATUS_PENDING;
                case 'p2p':
                    return Appointment::PAYMENT_STATUS_PENDING_P2P;
                default:
                    return Appointment::PAYMENT_STATUS_PENDING;
            }
        }
        return Appointment::PAYMENT_STATUS_PENDING;
    }

    /**
     * Handle payment processing
     */
    protected function handlePayment(Appointment $appointment, array $data): void
    {
        if (isset($data['payment_method'])) {
            switch ($data['payment_method']) {
                case 'loyalty_points':
                    $this->walletOperationService->debit(
                        $appointment->user_id,
                        $appointment->payment_amount,
                        'Appointment booking',
                        ['appointment_id' => $appointment->id]
                    );
                    $appointment->update(['payment_status' => Appointment::PAYMENT_STATUS_PAID]);
                    break;
                case 'p2p':
                    // No immediate payment processing for P2P
                    break;
                default:
                    // Handle other payment methods through PaymentService
                    $this->paymentService->processPayment([
                        'amount' => $appointment->payment_amount,
                        'currency' => 'USD',
                        'payment_method' => $data['payment_method'],
                        'appointment_id' => $appointment->id
                    ]);
            }
        }
    }

    /**
     * Handle appointment confirmation
     */
    protected function handleConfirmation(Appointment $appointment): void
    {
        // Update calendar events
        $this->calendarSyncService->updateCalendarEvent($appointment);

        // Send notifications
        $this->notificationService->sendAppointmentConfirmation($appointment);
    }

    /**
     * Handle appointment cancellation
     */
    protected function handleCancellation(Appointment $appointment): void
    {
        // Process refund if applicable
        if ($appointment->payment_status === Appointment::PAYMENT_STATUS_PAID) {
            $this->processRefund($appointment);
        }

        // Update calendar events
        $this->calendarSyncService->deleteCalendarEvent($appointment);

        // Send notifications
        $this->notificationService->sendAppointmentCancellation($appointment, 'Cancelled by business');
    }

    /**
     * Handle appointment completion
     */
    protected function handleCompletion(Appointment $appointment): void
    {
        // Process P2P payment if applicable
        if ($appointment->payment_status === Appointment::PAYMENT_STATUS_PENDING_P2P) {
            $appointment->update(['payment_status' => Appointment::PAYMENT_STATUS_PAID]);
        }

        // Trigger rewards
        $this->triggerRewards($appointment);

        // Send completion notification
        $this->notificationService->sendAppointmentCompletion($appointment);
    }

    /**
     * Handle no-show
     */
    protected function handleNoShow(Appointment $appointment): void
    {
        // Process refund if applicable
        if ($appointment->payment_status === Appointment::PAYMENT_STATUS_PAID) {
            $this->processRefund($appointment);
        }

        // Update calendar events
        $this->calendarSyncService->deleteCalendarEvent($appointment);

        // Send notifications
        $this->notificationService->sendAppointmentCancellation($appointment, 'No-show');
    }

    /**
     * Process refund for cancelled or no-show appointments
     */
    protected function processRefund(Appointment $appointment): void
    {
        if ($appointment->payment_method === 'loyalty_points') {
            $this->walletOperationService->credit(
                $appointment->user_id,
                $appointment->payment_amount,
                'Appointment cancellation refund',
                ['appointment_id' => $appointment->id]
            );
        } else {
            $this->paymentService->processRefund([
                'amount' => $appointment->payment_amount,
                'currency' => 'USD',
                'payment_method' => $appointment->payment_method,
                'appointment_id' => $appointment->id
            ]);
        }
    }

    /**
     * Trigger rewards for completed appointment
     */
    protected function triggerRewards(Appointment $appointment): void
    {
        // Loyalty points
        $this->loyaltyService->awardPoints(
            $appointment->user_id,
            $appointment->payment_amount,
            'Appointment completion',
            ['appointment_id' => $appointment->id]
        );

        // Referral rewards
        $this->referralService->processReferralReward(
            $appointment->user_id,
            $appointment->payment_amount,
            'Appointment completion',
            ['appointment_id' => $appointment->id]
        );

        // Gamification rewards
        $this->gamificationService->awardPoints(
            $appointment->user_id,
            'appointment_completion',
            ['appointment_id' => $appointment->id]
        );
    }
} 