<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class EventNotificationService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Send registration confirmation
     */
    public function sendRegistrationConfirmation(EventRegistration $registration): void
    {
        try {
            $this->notificationService->send(
                $registration->user,
                'event.registration.confirmed',
                [
                    'event_name' => $registration->event->name,
                    'event_date' => $registration->event->start_time->format('F j, Y'),
                    'event_time' => $registration->event->start_time->format('g:i A'),
                    'location' => $registration->event->location_address,
                    'ticket_tier' => $registration->ticketTier->name,
                    'amount_paid' => $registration->amount_paid,
                    'qr_code_url' => $this->getQRCodeUrl($registration)
                ],
                ['email', 'push', 'in_app']
            );
        } catch (\Exception $e) {
            Log::error('Failed to send registration confirmation', [
                'registration_id' => $registration->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send registration cancellation
     */
    public function sendRegistrationCancellation(EventRegistration $registration): void
    {
        try {
            $this->notificationService->send(
                $registration->user,
                'event.registration.cancelled',
                [
                    'event_name' => $registration->event->name,
                    'event_date' => $registration->event->start_time->format('F j, Y'),
                    'cancellation_reason' => $registration->cancellation_reason,
                    'refund_amount' => $registration->refund_amount
                ],
                ['email', 'push', 'in_app']
            );
        } catch (\Exception $e) {
            Log::error('Failed to send registration cancellation', [
                'registration_id' => $registration->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send event reminder
     */
    public function sendEventReminder(Event $event, int $hoursBefore): void
    {
        try {
            $event->registrations()
                ->where('status', EventRegistration::STATUS_CONFIRMED)
                ->with('user')
                ->chunk(100, function ($registrations) use ($event, $hoursBefore) {
                    foreach ($registrations as $registration) {
                        $this->notificationService->send(
                            $registration->user,
                            'event.reminder',
                            [
                                'event_name' => $event->name,
                                'event_date' => $event->start_time->format('F j, Y'),
                                'event_time' => $event->start_time->format('g:i A'),
                                'location' => $event->location_address,
                                'hours_before' => $hoursBefore,
                                'qr_code_url' => $this->getQRCodeUrl($registration)
                            ],
                            ['email', 'push', 'in_app']
                        );
                    }
                });
        } catch (\Exception $e) {
            Log::error('Failed to send event reminder', [
                'event_id' => $event->id,
                'hours_before' => $hoursBefore,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send event update
     */
    public function sendEventUpdate(Event $event, string $updateType, array $details = []): void
    {
        try {
            $event->registrations()
                ->where('status', EventRegistration::STATUS_CONFIRMED)
                ->with('user')
                ->chunk(100, function ($registrations) use ($event, $updateType, $details) {
                    foreach ($registrations as $registration) {
                        $this->notificationService->send(
                            $registration->user,
                            'event.update.' . $updateType,
                            array_merge([
                                'event_name' => $event->name,
                                'event_date' => $event->start_time->format('F j, Y'),
                                'event_time' => $event->start_time->format('g:i A')
                            ], $details),
                            ['email', 'push', 'in_app']
                        );
                    }
                });
        } catch (\Exception $e) {
            Log::error('Failed to send event update', [
                'event_id' => $event->id,
                'update_type' => $updateType,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send check-in confirmation
     */
    public function sendCheckInConfirmation(EventAttendance $attendance): void
    {
        try {
            $this->notificationService->send(
                $attendance->user,
                'event.check_in.confirmed',
                [
                    'event_name' => $attendance->event->name,
                    'check_in_time' => $attendance->check_in_time->format('g:i A'),
                    'status' => $attendance->status
                ],
                ['email', 'push', 'in_app']
            );
        } catch (\Exception $e) {
            Log::error('Failed to send check-in confirmation', [
                'attendance_id' => $attendance->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send refund confirmation
     */
    public function sendRefundConfirmation(EventRegistration $registration): void
    {
        try {
            $this->notificationService->send(
                $registration->user,
                'event.refund.confirmed',
                [
                    'event_name' => $registration->event->name,
                    'refund_amount' => $registration->refund_amount,
                    'refund_date' => $registration->refunded_at->format('F j, Y')
                ],
                ['email', 'push', 'in_app']
            );
        } catch (\Exception $e) {
            Log::error('Failed to send refund confirmation', [
                'registration_id' => $registration->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get QR code URL for registration
     */
    protected function getQRCodeUrl(EventRegistration $registration): string
    {
        // Implementation depends on your QR code generation and storage method
        // This is a placeholder that should be replaced with actual implementation
        return route('api.events.tickets.qr', [
            'registration' => $registration->id,
            'token' => encrypt($registration->id)
        ]);
    }
} 