<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTicketTier;
use App\Models\User;
use App\Services\WalletOperationService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EventRegistrationService
{
    protected $walletService;
    protected $paymentService;

    public function __construct(
        WalletOperationService $walletService,
        PaymentService $paymentService
    ) {
        $this->walletService = $walletService;
        $this->paymentService = $paymentService;
    }

    /**
     * Register a user for an event
     */
    public function registerUser(Event $event, User $user, array $data): EventRegistration
    {
        return DB::transaction(function () use ($event, $user, $data) {
            // Validate registration
            $this->validateRegistration($event, $user, $data);

            // Get ticket tier
            $ticketTier = $event->ticketTiers()->findOrFail($data['ticket_tier_id']);

            // Calculate payment amount
            $amount = $this->calculatePaymentAmount($ticketTier, $data);

            // Create registration
            $registration = EventRegistration::create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'ticket_tier_id' => $ticketTier->id,
                'status' => EventRegistration::STATUS_PENDING,
                'payment_status' => EventRegistration::PAYMENT_STATUS_PENDING,
                'amount_paid' => $amount,
                'metadata' => $data['metadata'] ?? null
            ]);

            // Process payment if required
            if ($amount > 0) {
                $this->processPayment($registration, $data);
            } else {
                $this->confirmRegistration($registration);
            }

            return $registration;
        });
    }

    /**
     * Validate registration
     */
    protected function validateRegistration(Event $event, User $user, array $data): void
    {
        // Check if event is published
        if ($event->status !== Event::STATUS_PUBLISHED) {
            throw new \Exception('Event is not available for registration.');
        }

        // Check if registration period is open
        if (!$event->isInRegistrationPeriod()) {
            throw new \Exception('Registration period is closed.');
        }

        // Check if user is already registered
        if ($event->registrations()->where('user_id', $user->id)->exists()) {
            throw new \Exception('User is already registered for this event.');
        }

        // Check if event is sold out
        if ($event->isSoldOut()) {
            throw new \Exception('Event is sold out.');
        }

        // Validate ticket tier
        $ticketTier = $event->ticketTiers()->findOrFail($data['ticket_tier_id']);
        if (!$ticketTier->isAvailable()) {
            throw new \Exception('Selected ticket tier is not available.');
        }
        if ($ticketTier->isSoldOut()) {
            throw new \Exception('Selected ticket tier is sold out.');
        }
    }

    /**
     * Calculate payment amount
     */
    protected function calculatePaymentAmount(EventTicketTier $ticketTier, array $data): float
    {
        $amount = $ticketTier->price;

        // Apply loyalty points if specified
        if (isset($data['loyalty_points_to_redeem'])) {
            $points = $data['loyalty_points_to_redeem']['amount'];
            $pointsValue = $this->walletService->calculatePointsValue($points);
            $amount = max(0, $amount - $pointsValue);
        }

        return $amount;
    }

    /**
     * Process payment for registration
     */
    protected function processPayment(EventRegistration $registration, array $data): void
    {
        try {
            // Process loyalty points if specified
            if (isset($data['loyalty_points_to_redeem'])) {
                $points = $data['loyalty_points_to_redeem']['amount'];
                $this->walletService->debit(
                    $registration->user,
                    $points,
                    'universal',
                    'Event registration: ' . $registration->event->name
                );
                $registration->update(['loyalty_points_redeemed' => $points]);
            }

            // Process payment if amount remains
            if ($registration->amount_paid > 0) {
                $payment = $this->paymentService->createPayment([
                    'user_id' => $registration->user_id,
                    'amount' => $registration->amount_paid,
                    'currency' => 'USD',
                    'payment_method' => $data['payment_method'],
                    'description' => 'Event registration: ' . $registration->event->name,
                    'metadata' => [
                        'event_id' => $registration->event_id,
                        'registration_id' => $registration->id
                    ]
                ]);

                $registration->update([
                    'payment_id' => $payment->id,
                    'payment_method' => $data['payment_method']
                ]);

                // Handle payment based on method
                switch ($data['payment_method']) {
                    case 'credit_card':
                        $this->paymentService->processCreditCardPayment($payment);
                        break;
                    case 'paypal':
                        $this->paymentService->processPayPalPayment($payment);
                        break;
                    case 'xendit':
                        $this->paymentService->processXenditPayment($payment);
                        break;
                    default:
                        throw new \Exception('Invalid payment method.');
                }
            }
        } catch (\Exception $e) {
            Log::error('Payment processing failed for registration: ' . $registration->id, [
                'error' => $e->getMessage(),
                'registration' => $registration->toArray()
            ]);
            throw $e;
        }
    }

    /**
     * Confirm registration
     */
    public function confirmRegistration(EventRegistration $registration): EventRegistration
    {
        return DB::transaction(function () use ($registration) {
            $registration->update([
                'status' => EventRegistration::STATUS_CONFIRMED,
                'payment_status' => EventRegistration::PAYMENT_STATUS_PAID
            ]);

            // Generate digital ticket
            $this->generateDigitalTicket($registration);

            return $registration;
        });
    }

    /**
     * Generate digital ticket
     */
    protected function generateDigitalTicket(EventRegistration $registration): void
    {
        // Generate QR code data
        $qrData = json_encode([
            'registration_id' => $registration->id,
            'event_id' => $registration->event_id,
            'user_id' => $registration->user_id,
            'ticket_tier_id' => $registration->ticket_tier_id
        ]);

        // Store QR code data in metadata
        $registration->update([
            'metadata' => array_merge($registration->metadata ?? [], [
                'qr_code_data' => $qrData
            ])
        ]);
    }

    /**
     * Cancel registration
     */
    public function cancelRegistration(EventRegistration $registration, User $cancelledBy, string $reason = null): EventRegistration
    {
        return DB::transaction(function () use ($registration, $cancelledBy, $reason) {
            if (!$registration->canBeCancelled()) {
                throw new \Exception('Registration cannot be cancelled.');
            }

            $registration->update([
                'status' => EventRegistration::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $cancelledBy->id,
                'cancellation_reason' => $reason
            ]);

            // Process refund if applicable
            if ($registration->isPaid()) {
                $this->processRefund($registration);
            }

            return $registration;
        });
    }

    /**
     * Process refund for registration
     */
    protected function processRefund(EventRegistration $registration): void
    {
        try {
            $registration->update(['refund_status' => EventRegistration::REFUND_STATUS_PENDING]);

            // Refund payment if applicable
            if ($registration->amount_paid > 0) {
                $refund = $this->paymentService->createRefund([
                    'payment_id' => $registration->payment_id,
                    'amount' => $registration->amount_paid,
                    'reason' => 'Event registration cancellation'
                ]);

                $registration->update([
                    'refund_status' => EventRegistration::REFUND_STATUS_PROCESSED,
                    'refund_amount' => $refund->amount,
                    'refunded_at' => now()
                ]);
            }

            // Refund loyalty points if applicable
            if ($registration->loyalty_points_redeemed > 0) {
                $this->walletService->credit(
                    $registration->user,
                    $registration->loyalty_points_redeemed,
                    'universal',
                    'Event registration cancellation: ' . $registration->event->name
                );
            }
        } catch (\Exception $e) {
            Log::error('Refund processing failed for registration: ' . $registration->id, [
                'error' => $e->getMessage(),
                'registration' => $registration->toArray()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's registrations
     */
    public function getUserRegistrations(User $user, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = $user->eventRegistrations()
            ->with(['event', 'ticketTier'])
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['payment_status']), function ($query) use ($filters) {
                $query->where('payment_status', $filters['payment_status']);
            })
            ->when(isset($filters['start_date']), function ($query) use ($filters) {
                $query->whereHas('event', function ($q) use ($filters) {
                    $q->where('start_time', '>=', $filters['start_date']);
                });
            })
            ->when(isset($filters['end_date']), function ($query) use ($filters) {
                $query->whereHas('event', function ($q) use ($filters) {
                    $q->where('end_time', '<=', $filters['end_date']);
                });
            });

        return $query->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }
} 