<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\BusinessOperatingHoursService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BusinessOperatingHoursController extends Controller
{
    protected $operatingHoursService;

    public function __construct(BusinessOperatingHoursService $operatingHoursService)
    {
        $this->operatingHoursService = $operatingHoursService;
    }

    /**
     * Get business operating hours
     */
    public function index(Business $business)
    {
        try {
            $hours = $this->operatingHoursService->getOperatingHours($business);

            return response()->json([
                'status' => 'success',
                'data' => $hours
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get operating hours',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update business operating hours
     */
    public function update(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'hours' => 'required|array',
            'hours.*.day_of_week' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'hours.*.opening_time' => 'required|date_format:H:i',
            'hours.*.closing_time' => 'required|date_format:H:i|after:hours.*.opening_time',
            'hours.*.is_closed' => 'boolean',
            'hours.*.is_24_hours' => 'boolean',
            'hours.*.break_times' => 'array',
            'hours.*.break_times.*.start_time' => 'required|date_format:H:i',
            'hours.*.break_times.*.end_time' => 'required|date_format:H:i|after:hours.*.break_times.*.start_time'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $hours = $this->operatingHoursService->updateOperatingHours($business, $request->hours);

            return response()->json([
                'status' => 'success',
                'message' => 'Operating hours updated successfully',
                'data' => $hours
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update operating hours',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Set special hours for a specific date
     */
    public function setSpecialHours(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i|after:opening_time',
            'is_closed' => 'boolean',
            'is_24_hours' => 'boolean',
            'break_times' => 'array',
            'break_times.*.start_time' => 'required|date_format:H:i',
            'break_times.*.end_time' => 'required|date_format:H:i|after:break_times.*.start_time',
            'reason' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $specialHours = $this->operatingHoursService->setSpecialHours(
                $business,
                $request->date,
                $request->all()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Special hours set successfully',
                'data' => $specialHours
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to set special hours',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if business is open
     */
    public function isOpen(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'datetime' => 'nullable|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $isOpen = $this->operatingHoursService->isOpen(
                $business,
                $request->datetime ? Carbon::parse($request->datetime) : now()
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'is_open' => $isOpen
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check business status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get next opening time
     */
    public function nextOpening(Business $business)
    {
        try {
            $nextOpening = $this->operatingHoursService->getNextOpeningTime($business);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'next_opening' => $nextOpening
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get next opening time',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get next closing time
     */
    public function nextClosing(Business $business)
    {
        try {
            $nextClosing = $this->operatingHoursService->getNextClosingTime($business);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'next_closing' => $nextClosing
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get next closing time',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get special hours
     */
    public function specialHours(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $specialHours = $this->operatingHoursService->getSpecialHours(
                $business,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'status' => 'success',
                'data' => $specialHours
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get special hours',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete special hours
     */
    public function deleteSpecialHours(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $this->operatingHoursService->deleteSpecialHours($business, $request->date);

            return response()->json([
                'status' => 'success',
                'message' => 'Special hours deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete special hours',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 