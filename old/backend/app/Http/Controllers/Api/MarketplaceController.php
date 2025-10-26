<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class MarketplaceController extends Controller
{
    protected $marketplaceService;

    public function __construct(MarketplaceService $marketplaceService)
    {
        $this->marketplaceService = $marketplaceService;
    }

    /**
     * Browse products with filters
     */
    public function browseProducts(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'prioritize_business_members',
                'has_loyalty_program',
                'category_id',
                'min_price',
                'max_price',
                'search'
            ]);

            $sort = $request->only(['field', 'direction']);
            $perPage = $request->input('per_page', 20);

            $products = $this->marketplaceService->browseProducts($filters, $sort, $perPage);

            return response()->json([
                'status' => 'success',
                'data' => $products
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add item to cart
     */
    public function addToCart(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => 'required|integer|min:1'
            ]);

            $cart = $this->marketplaceService->addToCart(auth()->id(), $data);

            return response()->json([
                'status' => 'success',
                'data' => $cart
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateCartItem(Request $request, $cartItemId): JsonResponse
    {
        try {
            $request->validate([
                'quantity' => 'required|integer|min:0'
            ]);

            $cart = $this->marketplaceService->updateCartItem(
                auth()->id(),
                $cartItemId,
                $request->quantity
            );

            return response()->json([
                'status' => 'success',
                'data' => $cart
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart($cartItemId): JsonResponse
    {
        try {
            $cart = $this->marketplaceService->removeFromCart(auth()->id(), $cartItemId);

            return response()->json([
                'status' => 'success',
                'data' => $cart
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Place order
     */
    public function placeOrder(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'type' => 'required|in:delivery,takeaway,dine_in',
                'delivery_address' => 'required_if:type,delivery',
                'delivery_notes' => 'nullable|string',
                'payment_method' => 'required|string'
            ]);

            $order = $this->marketplaceService->placeOrder(auth()->id(), $data);

            return response()->json([
                'status' => 'success',
                'data' => $order
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle dine-in QR scan
     */
    public function handleDineInQrScan(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'qr_data' => 'required|string',
                'latitude' => 'required|numeric',
                'longitude' => 'required|numeric'
            ]);

            $result = $this->marketplaceService->handleDineInQrScan(
                $data['qr_data'],
                $data['latitude'],
                $data['longitude']
            );

            return response()->json([
                'status' => 'success',
                'data' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle bill split
     */
    public function handleBillSplit(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'split_type' => 'required|in:items,percentage,amount',
                'splits' => 'required|array',
                'splits.*.user_id' => 'required|exists:users,id',
                'splits.*.value' => 'required|numeric'
            ]);

            $result = $this->marketplaceService->handleBillSplit($orderId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
} 