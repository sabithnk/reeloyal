<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\BusinessOrderService;
use App\Http\Requests\Business\Order\UpdateOrderStatusRequest;
use App\Http\Requests\Business\Order\UpdateOrderFulfillmentRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessOrderController extends Controller
{
    protected $orderService;

    public function __construct(BusinessOrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Get all orders
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->getOrders(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            OrderResource::collection($orders)
        );
    }

    /**
     * Get order details
     */
    public function show(Request $request, int $orderId): JsonResponse
    {
        $order = $this->orderService->getOrder(
            $request->user()->business_id,
            $orderId
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order)
        );
    }

    /**
     * Update order status
     */
    public function updateStatus(UpdateOrderStatusRequest $request, int $orderId): JsonResponse
    {
        $order = $this->orderService->updateOrderStatus(
            $request->user()->business_id,
            $orderId,
            $request->validated()
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order),
            'Order status updated successfully'
        );
    }

    /**
     * Update order fulfillment
     */
    public function updateFulfillment(UpdateOrderFulfillmentRequest $request, int $orderId): JsonResponse
    {
        $order = $this->orderService->updateOrderFulfillment(
            $request->user()->business_id,
            $orderId,
            $request->validated()
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order),
            'Order fulfillment updated successfully'
        );
    }

    /**
     * Cancel order
     */
    public function cancel(Request $request, int $orderId): JsonResponse
    {
        $order = $this->orderService->cancelOrder(
            $request->user()->business_id,
            $orderId,
            $request->input('reason')
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order),
            'Order cancelled successfully'
        );
    }

    /**
     * Refund order
     */
    public function refund(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'reason' => 'required|string',
            'items' => 'nullable|array',
            'items.*.id' => 'required|exists:order_items,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = $this->orderService->refundOrder(
            $request->user()->business_id,
            $orderId,
            $request->all()
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order),
            'Order refunded successfully'
        );
    }

    /**
     * Get order statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        $stats = $this->orderService->getOrderStatistics(
            $request->user()->business_id,
            $request->input('period', 'today')
        );

        return $this->successResponse($stats);
    }

    /**
     * Get order timeline
     */
    public function timeline(Request $request, int $orderId): JsonResponse
    {
        $timeline = $this->orderService->getOrderTimeline(
            $request->user()->business_id,
            $orderId
        );

        if (!$timeline) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse($timeline);
    }

    /**
     * Get order notes
     */
    public function notes(Request $request, int $orderId): JsonResponse
    {
        $notes = $this->orderService->getOrderNotes(
            $request->user()->business_id,
            $orderId
        );

        if (!$notes) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse($notes);
    }

    /**
     * Add order note
     */
    public function addNote(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'note' => 'required|string',
            'is_private' => 'boolean',
        ]);

        $note = $this->orderService->addOrderNote(
            $request->user()->business_id,
            $orderId,
            $request->all()
        );

        if (!$note) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            $note,
            'Note added successfully'
        );
    }

    /**
     * Get order fulfillment options
     */
    public function fulfillmentOptions(Request $request): JsonResponse
    {
        $options = $this->orderService->getFulfillmentOptions(
            $request->user()->business_id
        );

        return $this->successResponse($options);
    }

    /**
     * Get order shipping rates
     */
    public function shippingRates(Request $request, int $orderId): JsonResponse
    {
        $rates = $this->orderService->getShippingRates(
            $request->user()->business_id,
            $orderId
        );

        if (!$rates) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse($rates);
    }

    /**
     * Update order shipping
     */
    public function updateShipping(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'shipping_method' => 'required|string',
            'tracking_number' => 'nullable|string',
            'estimated_delivery' => 'nullable|date',
        ]);

        $order = $this->orderService->updateOrderShipping(
            $request->user()->business_id,
            $orderId,
            $request->all()
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            new OrderResource($order),
            'Shipping information updated successfully'
        );
    }

    /**
     * Get order payment information
     */
    public function paymentInfo(Request $request, int $orderId): JsonResponse
    {
        $payment = $this->orderService->getOrderPaymentInfo(
            $request->user()->business_id,
            $orderId
        );

        if (!$payment) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse($payment);
    }

    /**
     * Process order payment
     */
    public function processPayment(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'payment_method' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'transaction_id' => 'nullable|string',
        ]);

        $payment = $this->orderService->processOrderPayment(
            $request->user()->business_id,
            $orderId,
            $request->all()
        );

        if (!$payment) {
            return $this->errorResponse('Order not found', 404);
        }

        return $this->successResponse(
            $payment,
            'Payment processed successfully'
        );
    }
} 