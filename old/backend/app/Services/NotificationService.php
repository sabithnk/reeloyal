<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send appointment confirmation notification
     */
    public function sendAppointmentConfirmation(Appointment $appointment): void
    {
        try {
            // Send email to customer
            Mail::to($appointment->user->email)->send(new AppointmentConfirmationMail($appointment));

            // Send email to business
            Mail::to($appointment->business->email)->send(new BusinessAppointmentConfirmationMail($appointment));

            // Send email to staff if assigned
            if ($appointment->staff) {
                Mail::to($appointment->staff->email)->send(new StaffAppointmentConfirmationMail($appointment));
            }

            // Send SMS notifications if enabled
            if ($appointment->user->phone && $appointment->user->sms_notifications) {
                $this->sendSMS(
                    $appointment->user->phone,
                    "Your appointment with {$appointment->business->name} has been confirmed for " .
                    Carbon::parse($appointment->start_time)->format('M d, Y h:i A')
                );
            }

            // Send push notification
            $this->sendPushNotification(
                $appointment->user,
                'Appointment Confirmed',
                "Your appointment with {$appointment->business->name} has been confirmed"
            );
        } catch (\Exception $e) {
            Log::error('Failed to send appointment confirmation notification: ' . $e->getMessage());
        }
    }

    /**
     * Send appointment reminder notification
     */
    public function sendAppointmentReminder(Appointment $appointment): void
    {
        try {
            // Send email to customer
            Mail::to($appointment->user->email)->send(new AppointmentReminderMail($appointment));

            // Send SMS if enabled
            if ($appointment->user->phone && $appointment->user->sms_notifications) {
                $this->sendSMS(
                    $appointment->user->phone,
                    "Reminder: Your appointment with {$appointment->business->name} is tomorrow at " .
                    Carbon::parse($appointment->start_time)->format('h:i A')
                );
            }

            // Send push notification
            $this->sendPushNotification(
                $appointment->user,
                'Appointment Reminder',
                "Your appointment with {$appointment->business->name} is tomorrow"
            );
        } catch (\Exception $e) {
            Log::error('Failed to send appointment reminder notification: ' . $e->getMessage());
        }
    }

    /**
     * Send appointment cancellation notification
     */
    public function sendAppointmentCancellation(Appointment $appointment, string $reason): void
    {
        try {
            // Send email to customer
            Mail::to($appointment->user->email)->send(new AppointmentCancellationMail($appointment, $reason));

            // Send email to business
            Mail::to($appointment->business->email)->send(new BusinessAppointmentCancellationMail($appointment, $reason));

            // Send email to staff if assigned
            if ($appointment->staff) {
                Mail::to($appointment->staff->email)->send(new StaffAppointmentCancellationMail($appointment, $reason));
            }

            // Send SMS if enabled
            if ($appointment->user->phone && $appointment->user->sms_notifications) {
                $this->sendSMS(
                    $appointment->user->phone,
                    "Your appointment with {$appointment->business->name} has been cancelled"
                );
            }

            // Send push notification
            $this->sendPushNotification(
                $appointment->user,
                'Appointment Cancelled',
                "Your appointment with {$appointment->business->name} has been cancelled"
            );
        } catch (\Exception $e) {
            Log::error('Failed to send appointment cancellation notification: ' . $e->getMessage());
        }
    }

    /**
     * Send appointment rescheduling notification
     */
    public function sendAppointmentRescheduling(Appointment $appointment, array $oldTimes): void
    {
        try {
            // Send email to customer
            Mail::to($appointment->user->email)->send(new AppointmentReschedulingMail($appointment, $oldTimes));

            // Send email to business
            Mail::to($appointment->business->email)->send(new BusinessAppointmentReschedulingMail($appointment, $oldTimes));

            // Send email to staff if assigned
            if ($appointment->staff) {
                Mail::to($appointment->staff->email)->send(new StaffAppointmentReschedulingMail($appointment, $oldTimes));
            }

            // Send SMS if enabled
            if ($appointment->user->phone && $appointment->user->sms_notifications) {
                $this->sendSMS(
                    $appointment->user->phone,
                    "Your appointment with {$appointment->business->name} has been rescheduled to " .
                    Carbon::parse($appointment->start_time)->format('M d, Y h:i A')
                );
            }

            // Send push notification
            $this->sendPushNotification(
                $appointment->user,
                'Appointment Rescheduled',
                "Your appointment with {$appointment->business->name} has been rescheduled"
            );
        } catch (\Exception $e) {
            Log::error('Failed to send appointment rescheduling notification: ' . $e->getMessage());
        }
    }

    /**
     * Send appointment completion notification
     */
    public function sendAppointmentCompletion(Appointment $appointment): void
    {
        try {
            // Send email to customer
            Mail::to($appointment->user->email)->send(new AppointmentCompletionMail($appointment));

            // Send SMS if enabled
            if ($appointment->user->phone && $appointment->user->sms_notifications) {
                $this->sendSMS(
                    $appointment->user->phone,
                    "Thank you for your appointment with {$appointment->business->name}. " .
                    "Please leave a review to help us improve our services."
                );
            }

            // Send push notification
            $this->sendPushNotification(
                $appointment->user,
                'Appointment Completed',
                "Thank you for your appointment with {$appointment->business->name}"
            );
        } catch (\Exception $e) {
            Log::error('Failed to send appointment completion notification: ' . $e->getMessage());
        }
    }

    /**
     * Send SMS notification
     */
    protected function sendSMS(string $phone, string $message): void
    {
        // Implement SMS sending logic here
        // You can use services like Twilio, Nexmo, etc.
    }

    /**
     * Send push notification
     */
    protected function sendPushNotification(User $user, string $title, string $message): void
    {
        // Implement push notification logic here
        // You can use services like Firebase Cloud Messaging, OneSignal, etc.
    }
} 