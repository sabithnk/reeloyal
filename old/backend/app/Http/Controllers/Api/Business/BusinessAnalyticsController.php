<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Api\Business\BaseController;
use App\Services\BusinessAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class BusinessAnalyticsController extends BaseController
{
    protected $analyticsService;

    public function __construct(BusinessAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Get overall business performance metrics
     */
    public function getPerformanceMetrics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'group_by' => 'sometimes|in:day,week,month',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $metrics = $this->analyticsService->getPerformanceMetrics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->group_by ?? 'day'
            );

            return $this->sendResponse($metrics, 'Performance metrics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving performance metrics: ' . $e->getMessage());
            return $this->sendError('Error retrieving performance metrics', [], 500);
        }
    }

    /**
     * Get sales analytics
     */
    public function getSalesAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'group_by' => 'sometimes|in:day,week,month',
                'category_id' => 'sometimes|exists:categories,id',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getSalesAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->group_by ?? 'day',
                $request->category_id
            );

            return $this->sendResponse($analytics, 'Sales analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving sales analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving sales analytics', [], 500);
        }
    }

    /**
     * Get customer analytics
     */
    public function getCustomerAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'group_by' => 'sometimes|in:day,week,month',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getCustomerAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->group_by ?? 'day'
            );

            return $this->sendResponse($analytics, 'Customer analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving customer analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving customer analytics', [], 500);
        }
    }

    /**
     * Get product analytics
     */
    public function getProductAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'category_id' => 'sometimes|exists:categories,id',
                'limit' => 'sometimes|integer|min:1|max:100',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getProductAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->category_id,
                $request->limit ?? 10
            );

            return $this->sendResponse($analytics, 'Product analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving product analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving product analytics', [], 500);
        }
    }

    /**
     * Get staff performance analytics
     */
    public function getStaffAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'staff_id' => 'sometimes|exists:staff,id',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getStaffAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->staff_id
            );

            return $this->sendResponse($analytics, 'Staff analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving staff analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff analytics', [], 500);
        }
    }

    /**
     * Get loyalty program analytics
     */
    public function getLoyaltyAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'group_by' => 'sometimes|in:day,week,month',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getLoyaltyAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->group_by ?? 'day'
            );

            return $this->sendResponse($analytics, 'Loyalty analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty analytics', [], 500);
        }
    }

    /**
     * Get inventory analytics
     */
    public function getInventoryAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'category_id' => 'sometimes|exists:categories,id',
                'limit' => 'sometimes|integer|min:1|max:100',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getInventoryAnalytics(
                auth()->user()->business_id,
                $request->category_id,
                $request->limit ?? 10
            );

            return $this->sendResponse($analytics, 'Inventory analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving inventory analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving inventory analytics', [], 500);
        }
    }

    /**
     * Get financial analytics
     */
    public function getFinancialAnalytics(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'group_by' => 'sometimes|in:day,week,month',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $analytics = $this->analyticsService->getFinancialAnalytics(
                auth()->user()->business_id,
                $request->start_date,
                $request->end_date,
                $request->group_by ?? 'day'
            );

            return $this->sendResponse($analytics, 'Financial analytics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving financial analytics: ' . $e->getMessage());
            return $this->sendError('Error retrieving financial analytics', [], 500);
        }
    }

    /**
     * Export analytics report
     */
    public function exportReport(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'report_type' => 'required|in:sales,customer,product,staff,loyalty,inventory,financial',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'format' => 'required|in:csv,excel,pdf',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $report = $this->analyticsService->generateReport(
                auth()->user()->business_id,
                $request->report_type,
                $request->start_date,
                $request->end_date,
                $request->format
            );

            return $this->sendResponse($report, 'Report generated successfully');
        } catch (\Exception $e) {
            Log::error('Error generating report: ' . $e->getMessage());
            return $this->sendError('Error generating report', [], 500);
        }
    }
} 