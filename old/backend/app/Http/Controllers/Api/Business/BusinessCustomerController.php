<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\BusinessCustomerService;
use App\Http\Requests\Business\Customer\UpdateCustomerRequest;
use App\Http\Requests\Business\Customer\UpdateLoyaltyRequest;
use App\Http\Resources\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessCustomerController extends Controller
{
    protected $customerService;

    public function __construct(BusinessCustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    /**
     * Get all customers
     */
    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->getCustomers(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            CustomerResource::collection($customers)
        );
    }

    /**
     * Get customer details
     */
    public function show(Request $request, int $customerId): JsonResponse
    {
        $customer = $this->customerService->getCustomer(
            $request->user()->business_id,
            $customerId
        );

        if (!$customer) {
            return $this->errorResponse('Customer not found', 404);
        }

        return $this->successResponse(
            new CustomerResource($customer)
        );
    }

    /**
     * Update customer
     */
    public function update(UpdateCustomerRequest $request, int $customerId): JsonResponse
    {
        $customer = $this->customerService->updateCustomer(
            $request->user()->business_id,
            $customerId,
            $request->validated()
        );

        if (!$customer) {
            return $this->errorResponse('Customer not found', 404);
        }

        return $this->successResponse(
            new CustomerResource($customer),
            'Customer updated successfully'
        );
    }

    /**
     * Get customer orders
     */
    public function orders(Request $request, int $customerId): JsonResponse
    {
        $orders = $this->customerService->getCustomerOrders(
            $request->user()->business_id,
            $customerId,
            $request->all()
        );

        return $this->successResponse($orders);
    }

    /**
     * Get customer loyalty information
     */
    public function loyalty(Request $request, int $customerId): JsonResponse
    {
        $loyalty = $this->customerService->getCustomerLoyalty(
            $request->user()->business_id,
            $customerId
        );

        if (!$loyalty) {
            return $this->errorResponse('Customer not found', 404);
        }

        return $this->successResponse($loyalty);
    }

    /**
     * Update customer loyalty
     */
    public function updateLoyalty(UpdateLoyaltyRequest $request, int $customerId): JsonResponse
    {
        $loyalty = $this->customerService->updateCustomerLoyalty(
            $request->user()->business_id,
            $customerId,
            $request->validated()
        );

        if (!$loyalty) {
            return $this->errorResponse('Customer not found', 404);
        }

        return $this->successResponse(
            $loyalty,
            'Loyalty information updated successfully'
        );
    }

    /**
     * Get customer loyalty transactions
     */
    public function loyaltyTransactions(Request $request, int $customerId): JsonResponse
    {
        $transactions = $this->customerService->getCustomerLoyaltyTransactions(
            $request->user()->business_id,
            $customerId,
            $request->all()
        );

        return $this->successResponse($transactions);
    }

    /**
     * Get customer reviews
     */
    public function reviews(Request $request, int $customerId): JsonResponse
    {
        $reviews = $this->customerService->getCustomerReviews(
            $request->user()->business_id,
            $customerId,
            $request->all()
        );

        return $this->successResponse($reviews);
    }

    /**
     * Get customer statistics
     */
    public function statistics(Request $request, int $customerId): JsonResponse
    {
        $stats = $this->customerService->getCustomerStatistics(
            $request->user()->business_id,
            $customerId
        );

        if (!$stats) {
            return $this->errorResponse('Customer not found', 404);
        }

        return $this->successResponse($stats);
    }

    /**
     * Get customer segments
     */
    public function segments(Request $request): JsonResponse
    {
        $segments = $this->customerService->getCustomerSegments(
            $request->user()->business_id
        );

        return $this->successResponse($segments);
    }

    /**
     * Create customer segment
     */
    public function createSegment(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'criteria' => 'required|array',
            'criteria.*.field' => 'required|string',
            'criteria.*.operator' => 'required|string',
            'criteria.*.value' => 'required',
        ]);

        $segment = $this->customerService->createCustomerSegment(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            $segment,
            'Customer segment created successfully'
        );
    }

    /**
     * Update customer segment
     */
    public function updateSegment(Request $request, int $segmentId): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'criteria' => 'required|array',
            'criteria.*.field' => 'required|string',
            'criteria.*.operator' => 'required|string',
            'criteria.*.value' => 'required',
        ]);

        $segment = $this->customerService->updateCustomerSegment(
            $request->user()->business_id,
            $segmentId,
            $request->all()
        );

        if (!$segment) {
            return $this->errorResponse('Segment not found', 404);
        }

        return $this->successResponse(
            $segment,
            'Customer segment updated successfully'
        );
    }

    /**
     * Delete customer segment
     */
    public function deleteSegment(Request $request, int $segmentId): JsonResponse
    {
        $result = $this->customerService->deleteCustomerSegment(
            $request->user()->business_id,
            $segmentId
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            null,
            'Customer segment deleted successfully'
        );
    }

    /**
     * Get customer tags
     */
    public function tags(Request $request): JsonResponse
    {
        $tags = $this->customerService->getCustomerTags(
            $request->user()->business_id
        );

        return $this->successResponse($tags);
    }

    /**
     * Add customer tag
     */
    public function addTag(Request $request, int $customerId): JsonResponse
    {
        $request->validate([
            'tag' => 'required|string|max:50',
        ]);

        $result = $this->customerService->addCustomerTag(
            $request->user()->business_id,
            $customerId,
            $request->input('tag')
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            $result['tags'],
            'Tag added successfully'
        );
    }

    /**
     * Remove customer tag
     */
    public function removeTag(Request $request, int $customerId): JsonResponse
    {
        $request->validate([
            'tag' => 'required|string|max:50',
        ]);

        $result = $this->customerService->removeCustomerTag(
            $request->user()->business_id,
            $customerId,
            $request->input('tag')
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            $result['tags'],
            'Tag removed successfully'
        );
    }

    /**
     * Get customer notes
     */
    public function notes(Request $request, int $customerId): JsonResponse
    {
        $notes = $this->customerService->getCustomerNotes(
            $request->user()->business_id,
            $customerId
        );

        return $this->successResponse($notes);
    }

    /**
     * Add customer note
     */
    public function addNote(Request $request, int $customerId): JsonResponse
    {
        $request->validate([
            'note' => 'required|string',
            'is_private' => 'boolean',
        ]);

        $note = $this->customerService->addCustomerNote(
            $request->user()->business_id,
            $customerId,
            $request->all()
        );

        return $this->successResponse(
            $note,
            'Note added successfully'
        );
    }
} 