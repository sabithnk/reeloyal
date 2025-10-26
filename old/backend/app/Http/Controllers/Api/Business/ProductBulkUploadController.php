<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\BusinessProductService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductBulkUploadController extends Controller
{
    protected $productService;

    public function __construct(BusinessProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Upload products in bulk via CSV
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120' // 5MB max
        ]);

        try {
            $result = $this->productService->processBulkUpload(
                $request->user()->business_id,
                $request->file('file')
            );

            return response()->json([
                'success' => true,
                'message' => 'Bulk upload processed successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get bulk upload history
     */
    public function history(Request $request): JsonResponse
    {
        $history = $this->productService->getBulkUploadHistory(
            $request->user()->business_id
        );

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }

    /**
     * Get error report for a specific upload
     */
    public function errors(int $uploadId): JsonResponse
    {
        try {
            $errors = $this->productService->getBulkUploadErrors($uploadId);

            return response()->json([
                'success' => true,
                'data' => $errors
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Download CSV template
     */
    public function downloadTemplate()
    {
        return $this->productService->downloadTemplate();
    }
} 