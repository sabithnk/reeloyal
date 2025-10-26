<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Staff;
use App\Services\AppointmentService;
use App\Services\AppointmentPaymentService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BusinessAppointmentController extends Controller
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
     * Get business appointments
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'nullable|string|in:pending,confirmed,completed,cancelled,no_show',
            'staff_id' => 'nullable|exists:staff,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::where('business_id', auth()->user()->business_id)
            ->with(['user', 'service', 'staff']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->staff_id) {
            $query->where('staff_id', $request->staff_id);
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
        if ($appointment->business_id !== auth()->user()->business_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $appointment->load(['user', 'service', 'staff']);

        return response()->json(['appointment' => $appointment]);
    }

    /**
     * Update appointment status
     */
    public function updateStatus(Request $request, Appointment $appointment)
    {
        if ($appointment->business_id !== auth()->user()->business_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:confirmed,completed,cancelled,no_show',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $appointment = $this->appointmentService->updateStatus(
                $appointment,
                $request->status,
                $request->notes
            );

            return response()->json([
                'message' => 'Appointment status updated successfully',
                'appointment' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Confirm P2P payment
     */
    public function confirmP2PPayment(Request $request, Appointment $appointment)
    {
        if ($appointment->business_id !== auth()->user()->business_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $this->appointmentPaymentService->confirmP2PPayment($appointment);

            return response()->json(['message' => 'P2P payment confirmed successfully']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get staff availability
     */
    public function getStaffAvailability(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'staff_id' => 'required|exists:staff,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $staff = Staff::findOrFail($request->staff_id);
        if ($staff->business_id !== auth()->user()->business_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $availability = $this->availabilityService->getStaffAvailability(
            auth()->user()->business_id,
            $staff->id,
            $request->start_date,
            $request->end_date
        );

        return response()->json(['availability' => $availability]);
    }

    /**
     * Block time slots
     */
    public function blockTimeSlots(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'staff_id' => 'nullable|exists:staff,id',
            'slots' => 'required|array',
            'slots.*.start' => 'required|date',
            'slots.*.end' => 'required|date|after:slots.*.start',
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->staff_id) {
            $staff = Staff::findOrFail($request->staff_id);
            if ($staff->business_id !== auth()->user()->business_id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        try {
            $this->availabilityService->blockTimeSlots(
                auth()->user()->business_id,
                $request->staff_id,
                $request->slots,
                $request->reason
            );

            return response()->json(['message' => 'Time slots blocked successfully']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get appointment statistics
     */
    public function getStatistics(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::where('business_id', auth()->user()->business_id);

        if ($request->start_date) {
            $query->whereDate('start_time', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->whereDate('start_time', '<=', $request->end_date);
        }

        $statistics = [
            'total' => $query->count(),
            'pending' => $query->where('status', Appointment::STATUS_PENDING)->count(),
            'confirmed' => $query->where('status', Appointment::STATUS_CONFIRMED)->count(),
            'completed' => $query->where('status', Appointment::STATUS_COMPLETED)->count(),
            'cancelled' => $query->where('status', Appointment::STATUS_CANCELLED)->count(),
            'no_show' => $query->where('status', Appointment::STATUS_NO_SHOW)->count(),
            'total_revenue' => $query->where('payment_status', Appointment::PAYMENT_STATUS_PAID)
                ->sum('payment_amount'),
            'average_rating' => $query->whereNotNull('rating')
                ->avg('rating'),
        ];

        return response()->json(['statistics' => $statistics]);
    }
} 