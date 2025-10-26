<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Business;
use App\Services\AppointmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminAppointmentController extends Controller
{
    protected $appointmentService;

    public function __construct(AppointmentService $appointmentService)
    {
        $this->appointmentService = $appointmentService;
    }

    /**
     * Get all appointments
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|exists:businesses,id',
            'status' => 'nullable|string|in:pending,confirmed,completed,cancelled,no_show',
            'payment_status' => 'nullable|string|in:pending,paid,refunded',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::with(['business', 'user', 'service', 'staff']);

        if ($request->business_id) {
            $query->where('business_id', $request->business_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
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
        $appointment->load(['business', 'user', 'service', 'staff']);

        return response()->json(['appointment' => $appointment]);
    }

    /**
     * Update appointment status
     */
    public function updateStatus(Request $request, Appointment $appointment)
    {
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
     * Get appointment statistics
     */
    public function getStatistics(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|exists:businesses,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::query();

        if ($request->business_id) {
            $query->where('business_id', $request->business_id);
        }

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

    /**
     * Get business appointment statistics
     */
    public function getBusinessStatistics(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Appointment::query();

        if ($request->start_date) {
            $query->whereDate('start_time', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->whereDate('start_time', '<=', $request->end_date);
        }

        $businessStats = Business::withCount(['appointments' => function ($q) use ($query) {
            $q->whereIn('id', $query->pluck('id'));
        }])
        ->withSum(['appointments' => function ($q) use ($query) {
            $q->whereIn('id', $query->pluck('id'))
                ->where('payment_status', Appointment::PAYMENT_STATUS_PAID);
        }], 'payment_amount')
        ->withAvg(['appointments' => function ($q) use ($query) {
            $q->whereIn('id', $query->pluck('id'))
                ->whereNotNull('rating');
        }], 'rating')
        ->orderBy('appointments_count', 'desc')
        ->paginate($request->per_page ?? 15);

        return response()->json(['business_statistics' => $businessStats]);
    }
} 