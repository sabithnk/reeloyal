<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletOperationService;
use App\Services\LoyaltyService;
use App\Services\ReferralService;
use App\Services\GamificationService;
use App\Services\CommunicationService;
use App\Events\OrderPlaced;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class MarketplaceService extends BaseService
{
    protected $walletOperationService;
    protected $loyaltyService;
    protected $referralService;
    protected $gamificationService;
    protected $communicationService;

    public function __construct(
        WalletOperationService $walletOperationService,
        LoyaltyService $loyaltyService,
        ReferralService $referralService,
        GamificationService $gamificationService,
        CommunicationService $communicationService
    ) {
        $this->walletOperationService = $walletOperationService;
        $this->loyaltyService = $loyaltyService;
        $this->referralService = $referralService;
        $this->gamificationService = $gamificationService;
        $this->communicationService = $communicationService;
    }

    /**
     * Browse products with filters and sorting
     */
    public function browseProducts(array $filters = [], array $sort = [], int $perPage = 20)
    {
        $query = Product::query()
            ->with(['business', 'category', 'images'])
            ->where('is_active', true);

        // Apply business member priority
        if (isset($filters['prioritize_business_members']) && $filters['prioritize_business_members']) {
            $query->whereHas('business', function ($q) {
                $q->where('is_business_member', true)
                  ->where('is_active', true);
            });
        }

        // Apply loyalty program filter
        if (isset($filters['has_loyalty_program']) && $filters['has_loyalty_program']) {
            $query->whereHas('business', function ($q) {
                $q->whereHas('loyaltyProgram', function ($q) {
                    $q->where('is_active', true);
                });
            });
        }

        // Apply category filter
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Apply price range filter
        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        // Apply search term
        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('description', 'like', '%' . $filters['search'] . '%')
                    ->orWhereHas('business', function ($q) use ($filters) {
                        $q->where('name', 'like', '%' . $filters['search'] . '%');
                    });
            });
        }

        // Apply sorting
        if (isset($sort['field'])) {
            $direction = $sort['direction'] ?? 'asc';
            $query->orderBy($sort['field'], $direction);
        } else {
            // Default sorting by business member status and then by name
            $query->orderByRaw('CASE WHEN businesses.is_business_member = 1 THEN 0 ELSE 1 END')
                ->orderBy('businesses.name')
                ->orderBy('products.name');
        }

        $products = $query->paginate($perPage);

        // Enhance product data with business member and loyalty program info
        $products->getCollection()->transform(function ($product) {
            $product->is_business_member = $product->business->is_business_member;
            $product->has_loyalty_program = $product->business->loyaltyProgram()->exists();
            $product->estimated_points = $this->calculateEstimatedPointsForProduct($product);
            return $product;
        });

        return $products;
    }

    /**
     * Calculate estimated points for a product
     */
    protected function calculateEstimatedPointsForProduct($product)
    {
        if (!$product->business->loyaltyProgram()->exists()) {
            return null;
        }

        $loyaltyProgram = $product->business->loyaltyProgram;
        $pointsRate = $loyaltyProgram->points_rate ?? config('loyalty.default_points_rate', 1);
        
        return [
            'amount' => round($product->price * $pointsRate),
            'wallet_type' => $loyaltyProgram->wallet_type ?? 'universal'
        ];
    }

    /**
     * Add item to cart
     */
    public function addToCart($userId, array $data)
    {
        try {
            DB::beginTransaction();

            // Get or create cart
            $cart = Cart::firstOrCreate(
                ['user_id' => $userId],
                ['status' => 'active']
            );

            // Validate product
            $product = Product::findOrFail($data['product_id']);
            if (!$product->is_active) {
                throw new Exception('Product is not available');
            }

            // Check if item already exists in cart
            $cartItem = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $data['product_id'])
                ->first();

            if ($cartItem) {
                // Update quantity
                $cartItem->quantity += $data['quantity'];
                $cartItem->save();
            } else {
                // Create new cart item
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $data['product_id'],
                    'quantity' => $data['quantity'],
                    'price' => $product->price,
                    'created_by' => $userId
                ]);
            }

            DB::commit();
            return $cart->load('items.product');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error adding item to cart: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateCartItem($userId, $cartItemId, $quantity)
    {
        try {
            DB::beginTransaction();

            $cartItem = CartItem::whereHas('cart', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })->findOrFail($cartItemId);

            if ($quantity <= 0) {
                $cartItem->delete();
            } else {
                $cartItem->quantity = $quantity;
                $cartItem->save();
            }

            DB::commit();
            return $cartItem->cart->load('items.product');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating cart item: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart($userId, $cartItemId)
    {
        try {
            DB::beginTransaction();

            $cartItem = CartItem::whereHas('cart', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })->findOrFail($cartItemId);

            $cartItem->delete();

            DB::commit();
            return $cartItem->cart->load('items.product');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error removing item from cart: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Place order from cart
     */
    public function placeOrder($userId, array $data)
    {
        try {
            DB::beginTransaction();

            // Get cart
            $cart = Cart::where('user_id', $userId)
                ->where('status', 'active')
                ->with(['items.product.business', 'items.product.business.loyaltyProgram'])
                ->firstOrFail();

            if ($cart->items->isEmpty()) {
                throw new Exception('Cart is empty');
            }

            // Validate cart items
            foreach ($cart->items as $item) {
                if (!$item->product->is_active) {
                    throw new Exception('Product ' . $item->product->name . ' is not available');
                }
                if ($item->product->stock < $item->quantity) {
                    throw new Exception('Insufficient stock for ' . $item->product->name);
                }
            }

            // Calculate totals
            $subtotal = $cart->items->sum(function ($item) {
                return $item->price * $item->quantity;
            });

            $commission = $this->calculateCommission($subtotal);
            $total = $subtotal + $commission;

            // Handle loyalty points redemption if requested
            $pointsRedeemed = 0;
            if (!empty($data['loyalty_points_to_redeem'])) {
                $pointsRedeemed = $this->handleLoyaltyRedemption($data['loyalty_points_to_redeem'], $userId);
                $total -= $pointsRedeemed;
            }

            // Create order
            $order = Order::create([
                'user_id' => $userId,
                'business_id' => $cart->items->first()->product->business_id,
                'type' => $data['type'] ?? 'delivery',
                'status' => 'pending',
                'subtotal' => $subtotal,
                'commission' => $commission,
                'total' => $total,
                'points_redeemed' => $pointsRedeemed,
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_notes' => $data['delivery_notes'] ?? null,
                'created_by' => $userId
            ]);

            // Create order items
            foreach ($cart->items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'created_by' => $userId
                ]);

                // Update product stock
                $item->product->decrement('stock', $item->quantity);
            }

            // Calculate estimated points to be earned
            $estimatedPoints = $this->calculateEstimatedPoints($order);

            // Process payment
            $paymentResult = $this->processPayment($order, $data['payment_method'], $data);

            // Update order with payment details
            $order->payment_id = $paymentResult['payment_id'];
            $order->payment_status = 'completed';
            $order->save();

            // Process loyalty points
            $this->loyaltyService->awardPointsForPurchase(
                $userId,
                $order->business_id,
                $total
            );

            // Process referral commission
            $this->referralService->processTransactionCommission(
                $userId,
                $order->business_id,
                $total,
                $commission
            );

            // Process gamification
            $this->gamificationService->processPurchaseForGamification(
                $userId,
                $order->id,
                $total,
                $order->business_id
            );

            // Create chat session
            $this->communicationService->createOrderChatSession(
                $userId,
                $order->business_id,
                $order->id
            );

            // Clear cart
            $cart->status = 'completed';
            $cart->save();

            // Dispatch event
            event(new OrderPlaced($order));

            DB::commit();

            return [
                'order' => $order->load(['items.product', 'business']),
                'estimated_points' => $estimatedPoints
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error placing order: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calculate commission for an order
     */
    protected function calculateCommission($amount)
    {
        $commissionRate = config('marketplace.commission_rate', 0.05); // 5% default
        return $amount * $commissionRate;
    }

    /**
     * Process payment for an order
     */
    protected function processPayment($order, $paymentMethod, $input)
    {
        if ($paymentMethod->is_cod) {
            // Validate COD settings
            if (!$paymentMethod->isCodEnabledForOrderType($order->order_type)) {
                throw new \Exception('Cash on Delivery is not available for this order type.');
            }

            if (!$paymentMethod->isCodEnabledForAmount($order->total_amount)) {
                throw new \Exception('Cash on Delivery is not available for this order amount.');
            }

            // Handle COD verification if required
            if ($paymentMethod->getCodSettings()['requires_verification']) {
                $this->handleCodVerification($order, $paymentMethod);
            }

            // Update order with COD payment details
            $order->update([
                'payment_status' => 'pending',
                'payment_method' => 'cod',
                'payment_details' => [
                    'method' => 'cod',
                    'status' => 'pending',
                    'verification_status' => $paymentMethod->getCodSettings()['requires_verification'] ? 'pending' : 'not_required',
                    'delivery_instructions' => $input['delivery_instructions'] ?? null,
                ],
            ]);

            return true;
        }

        // Handle other payment methods
        return $this->processOnlinePayment($order, $paymentMethod, $input);
    }

    protected function handleCodVerification($order, $paymentMethod)
    {
        $settings = $paymentMethod->getCodSettings();
        
        if ($settings['verification_method'] === 'otp') {
            // Generate and send OTP
            $otp = rand(100000, 999999);
            $expiresAt = now()->addMinutes($settings['otp_validity_minutes']);
            
            // Store OTP in cache
            Cache::put("cod_verification_{$order->id}", [
                'otp' => $otp,
                'expires_at' => $expiresAt,
            ], $settings['otp_validity_minutes'] * 60);

            // Send OTP to customer
            $this->sendCodVerificationOtp($order->user, $otp);
        }
    }

    protected function verifyCodOtp($order, $otp)
    {
        $cachedData = Cache::get("cod_verification_{$order->id}");
        
        if (!$cachedData) {
            throw new \Exception('Verification code has expired.');
        }

        if ($cachedData['otp'] != $otp) {
            throw new \Exception('Invalid verification code.');
        }

        // Update order payment details
        $order->update([
            'payment_details' => array_merge($order->payment_details ?? [], [
                'verification_status' => 'verified',
                'verified_at' => now(),
            ]),
        ]);

        // Clear verification data
        Cache::forget("cod_verification_{$order->id}");

        return true;
    }

    protected function sendCodVerificationOtp($user, $otp)
    {
        // Send OTP via SMS or email
        // Implementation depends on your notification system
        Notification::send($user, new CodVerificationOtp($otp));
    }

    /**
     * Place a new order in the marketplace
     */
    public function placeOrderFromData(array $data)
    {
        try {
            DB::beginTransaction();

            // Validate cart contents, product availability, prices
            $this->validateOrderData($data);

            // Calculate Reeloyal's commission
            $commission = $this->calculateCommission($data['total_amount']);

            // Handle loyalty points redemption if requested
            if (!empty($data['loyalty_points_to_redeem'])) {
                $this->handleLoyaltyRedemption($data);
            }

            // Create the order record
            $order = $this->createOrder($data);

            // Dispatch OrderPlaced event
            event(new OrderPlaced($order));

            DB::commit();

            return [
                'order_id' => $order->id,
                'status' => $order->status,
                'estimated_points_earned' => $this->calculateEstimatedPoints($order),
                'payment_url' => $this->generatePaymentUrl($order)
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error placing order: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update order status and trigger rewards
     */
    public function updateOrderStatus($orderId, $newStatus)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            $oldStatus = $order->status;
            $order->status = $newStatus;
            $order->save();

            // If order is completed/delivered, trigger rewards
            if (in_array($newStatus, ['completed', 'delivered']) && 
                !in_array($oldStatus, ['completed', 'delivered'])) {
                
                // Award loyalty points
                $this->loyaltyService->awardPointsForPurchase(
                    $order->customer_id,
                    $order->business_id,
                    $order->total_amount
                );

                // Process referral rewards
                $this->referralService->processTransactionCommission(
                    $order->customer_id,
                    $order->business_id,
                    $order->total_amount,
                    $order->commission_amount
                );

                // Trigger gamification
                $this->gamificationService->processPurchaseForGamification(
                    $order->customer_id,
                    $order->id,
                    $order->total_amount,
                    $order->business_id
                );
            }

            // Dispatch OrderStatusUpdated event
            event(new OrderStatusUpdated($order, $oldStatus, $newStatus));

            DB::commit();

            return $order;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating order status: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle dine-in QR code scanning
     */
    public function handleDineInQrScan($qrData, $latitude, $longitude)
    {
        try {
            // Parse QR data to get business_id and table_id
            $qrInfo = $this->parseQrData($qrData);
            
            // Validate geolocation
            $this->validateGeolocation($qrInfo['business_id'], $latitude, $longitude);

            return [
                'business_id' => $qrInfo['business_id'],
                'table_id' => $qrInfo['table_id'],
                'menu_url' => $this->generateMenuUrl($qrInfo['business_id'])
            ];

        } catch (Exception $e) {
            Log::error('Error handling dine-in QR scan: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle bill splitting for dine-in orders
     */
    public function handleBillSplit($orderId, array $splitData)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            
            // Create split orders
            $splitOrders = $this->createSplitOrders($order, $splitData);

            // Generate payment URLs for each split
            $paymentUrls = $this->generateSplitPaymentUrls($splitOrders);

            DB::commit();

            return [
                'split_orders' => $splitOrders,
                'payment_urls' => $paymentUrls
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling bill split: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Validate order data
     */
    protected function validateOrderData(array $data)
    {
        // Validate cart items
        if (empty($data['cart_items'])) {
            throw new Exception('Cart is empty');
        }

        // Validate delivery type
        if (!in_array($data['delivery_type'], ['home_delivery', 'dine_in', 'takeaway'])) {
            throw new Exception('Invalid delivery type');
        }

        // Validate business operating hours
        $this->validateBusinessOperatingHours($data['business_id']);

        // Validate product availability and prices
        $this->validateCartItems($data['cart_items']);
    }

    /**
     * Handle loyalty points redemption
     */
    protected function handleLoyaltyRedemption(array $redemptionData, $userId)
    {
        $amount = 0;

        if (isset($redemptionData['universal_wallet_id'])) {
            $amount += $this->walletOperationService->debit(
                $redemptionData['universal_wallet_id'],
                $redemptionData['amount'],
                'Order payment',
                WalletTransaction::TYPE_REDEMPTION
            );
        }

        if (isset($redemptionData['business_loyalty_wallet_id'])) {
            $amount += $this->walletOperationService->debit(
                $redemptionData['business_loyalty_wallet_id'],
                $redemptionData['amount'],
                'Order payment',
                WalletTransaction::TYPE_REDEMPTION
            );
        }

        return $amount;
    }

    /**
     * Create order record
     */
    protected function createOrder(array $data)
    {
        return Order::create([
            'customer_id' => auth()->id(),
            'business_id' => $data['business_id'],
            'delivery_type' => $data['delivery_type'],
            'address_id' => $data['address_id'] ?? null,
            'table_id' => $data['table_id'] ?? null,
            'pickup_time' => $data['pickup_time'] ?? null,
            'items' => $data['cart_items'],
            'total_amount' => $this->calculateTotalAmount($data['cart_items']),
            'commission_amount' => $this->calculateCommission($data),
            'status' => 'pending',
            'notes' => $data['notes'] ?? null
        ]);
    }

    /**
     * Calculate estimated points for an order
     */
    protected function calculateEstimatedPoints($order)
    {
        $points = $this->loyaltyService->calculatePointsForAmount(
            $order->customer_id,
            $order->business_id,
            $order->total_amount
        );

        return [
            'amount' => $points,
            'wallet_type' => $this->determineWalletType($order->business_id)
        ];
    }

    /**
     * Generate payment URL
     */
    protected function generatePaymentUrl($order)
    {
        // Implementation depends on payment gateway
        return route('payment.process', ['order_id' => $order->id]);
    }

    /**
     * Parse QR data
     */
    protected function parseQrData($qrData)
    {
        // Implementation depends on QR code format
        return json_decode($qrData, true);
    }

    /**
     * Validate geolocation
     */
    protected function validateGeolocation($businessId, $latitude, $longitude)
    {
        $business = Business::findOrFail($businessId);
        $distance = $this->calculateDistance(
            $latitude,
            $longitude,
            $business->latitude,
            $business->longitude
        );

        $maxDistance = config('marketplace.dine_in.max_distance');
        if ($distance > $maxDistance) {
            throw new Exception('You must be on premises to place a dine-in order');
        }
    }

    /**
     * Calculate distance between two points
     */
    protected function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        // Implementation using Haversine formula
        $earthRadius = 6371; // km

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta/2) * sin($lonDelta/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }

    /**
     * Generate menu URL
     */
    protected function generateMenuUrl($businessId)
    {
        return route('business.menu', ['business_id' => $businessId]);
    }

    /**
     * Create split orders
     */
    protected function createSplitOrders($order, array $splitData)
    {
        $splitOrders = [];
        
        foreach ($splitData as $split) {
            $splitOrder = $order->replicate();
            $splitOrder->parent_order_id = $order->id;
            $splitOrder->total_amount = $split['amount'];
            $splitOrder->items = $split['items'];
            $splitOrder->save();
            
            $splitOrders[] = $splitOrder;
        }
        
        return $splitOrders;
    }

    /**
     * Generate payment URLs for split orders
     */
    protected function generateSplitPaymentUrls($splitOrders)
    {
        $urls = [];
        
        foreach ($splitOrders as $order) {
            $urls[$order->id] = $this->generatePaymentUrl($order);
        }
        
        return $urls;
    }

    /**
     * Determine wallet type for points
     */
    protected function determineWalletType($businessId)
    {
        $business = Business::findOrFail($businessId);
        
        return $business->hasBusinessLoyaltyWallet() 
            ? Wallet::TYPE_BUSINESS_LOYALTY 
            : Wallet::TYPE_UNIVERSAL;
    }
} 