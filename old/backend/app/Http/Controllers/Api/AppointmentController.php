<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Service;
use App\Services\AppointmentService;
use App\Services\AppointmentPaymentService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppointmentController extends Controller
{
    protected $appointmentService;
    protected $appointmentPaymentService;
    protected $availabilityService;

    public function __construct(
        AppointmentService $appointmentService,
        AppointmentPaymentService $appointmentPaymentService,
        AvailabilityService $availabilityService
    ) {
        $this->appointmentService = $appointmentService;
        $this->appointmentPaymentService = $appointmentPaymentService;
        $this->availabilityService = $availabilityService;
    }

    /**
     * Get available time slots for a service
     */
    public function getAvailableSlots(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|exists:businesses,id',
            'service_id' => 'required|exists:services,id',
            'staff_id' => 'nullable|exists:staff,id',
            'date' => 'required|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $slots = $this->availabilityService->getAvailableTimeSlots(
            $request->business_id,
            $request->service_id,
            $request->staff_id,
            $request->date
        );

        return response()->json(['slots' => $slots]);
    }

    /**
     * Book a new appointment
     */
    public function book(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|exists:businesses,id',
            'service_id' => 'required|exists:services,id',
            'staff_id' => 'nullable|exists:staff,id',
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i:s',
            'payment_method' => 'required|string',
            'payment_details' => 'nullable|array',
            'customer_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $appointment = $this->appointmentService->bookAppointment([
                'business_id' => $request->business_id,
                'user_id' => auth()->id(),
                'service_id' => $request->service_id,
                'staff_id' => $request->staff_id,
                'date' => $request->date,
                'time' => $request->time,
                'payment_method' => $request->payment_method,
                'payment_details' => $request->payment_details,
                'customer_notes' => $request->customer_notes,
            ]);

            return response()->json([
                'message' => 'Appointment booked successfully',
                'appointment' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get user's appointments
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'nullable|string|in:pending,confirmed,completed,cancelled,no_show',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::where('user_id', auth()->id())
            ->with(['business', 'service', 'staff']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->start_date) {
            $query->whereDate('start_time', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->whereDate('start_time', '<=', $request->end_date);
        }

        $appointments = $query->orderBy('start_time', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json(['appointments' => $appointments]);
    }

    /**
     * Get appointment details
     */
    public function show(Appointment $appointment)
    {
        if ($appointment->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $appointment->load(['business', 'service', 'staff']);

        return response()->json(['appointment' => $appointment]);
    }

    /**
     * Cancel appointment
     */
    public function cancel(Request $request, Appointment $appointment)
    {
        if ($appointment->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $this->appointmentService->updateStatus(
                $appointment,
                Appointment::STATUS_CANCELLED,
                $request->reason
            );

            return response()->json(['message' => 'Appointment cancelled successfully']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Reschedule appointment
     */
    public function reschedule(Request $request, Appointment $appointment)
    {
        if ($appointment->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i:s',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $newStartTime = Carbon::parse($request->date . ' ' . $request->time);
            $newEndTime = $newStartTime->copy()->addMinutes($appointment->service->duration);

            $appointment = $this->appointmentService->rescheduleAppointment($appointment, [
                'start_time' => $newStartTime,
                'end_time' => $newEndTime
            ]);

            return response()->json([
                'message' => 'Appointment rescheduled successfully',
                'appointment' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get available payment methods
     */
    public function getPaymentMethods(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|exists:businesses,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $business = Business::findOrFail($request->business_id);
        $methods = $this->appointmentPaymentService->getAvailablePaymentMethodsForUser(
            auth()->user(),
            $business
        );

        return response()->json(['payment_methods' => $methods]);
    }
} 