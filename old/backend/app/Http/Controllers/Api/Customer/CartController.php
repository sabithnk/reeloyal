<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartController extends BaseController
{
    public function show(Request $request)
    {
        try {
            $cart = $request->user()->cart()->with([
                'items.product',
                'items.variant',
                'items.product.images',
                'items.variant.images',
            ])->first();

            if (!$cart) {
                $cart = $request->user()->cart()->create();
            }

            return $this->sendResponse(
                new CartResource($cart),
                'Cart retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving cart: ' . $e->getMessage());
        }
    }

    public function addItem(Request $request)
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'variant_id' => 'nullable|exists:product_variants,id',
                'quantity' => 'required|integer|min:1',
            ]);

            $user = $request->user();
            $cart = $user->cart()->firstOrCreate();

            // Check product availability
            $product = Product::findOrFail($request->product_id);
            if ($product->status !== 'active') {
                return $this->sendError('Product is not available.');
            }

            // Check variant availability if provided
            if ($request->has('variant_id')) {
                $variant = ProductVariant::findOrFail($request->variant_id);
                if ($variant->product_id !== $product->id) {
                    return $this->sendError('Invalid variant for this product.');
                }
                if ($variant->stock_quantity < $request->quantity) {
                    return $this->sendError('Insufficient stock for selected variant.');
                }
            } else {
                if ($product->stock_quantity < $request->quantity) {
                    return $this->sendError('Insufficient stock for this product.');
                }
            }

            // Check if item already exists in cart
            $existingItem = $cart->items()
                ->where('product_id', $request->product_id)
                ->where('variant_id', $request->variant_id)
                ->first();

            if ($existingItem) {
                // Update quantity
                $newQuantity = $existingItem->quantity + $request->quantity;
                if ($request->has('variant_id')) {
                    if ($variant->stock_quantity < $newQuantity) {
                        return $this->sendError('Insufficient stock for selected variant.');
                    }
                } else {
                    if ($product->stock_quantity < $newQuantity) {
                        return $this->sendError('Insufficient stock for this product.');
                    }
                }

                $existingItem->update([
                    'quantity' => $newQuantity,
                    'price' => $request->has('variant_id') ? $variant->price : $product->price,
                    'subtotal' => $newQuantity * ($request->has('variant_id') ? $variant->price : $product->price),
                ]);
            } else {
                // Add new item
                $cart->items()->create([
                    'product_id' => $request->product_id,
                    'variant_id' => $request->variant_id,
                    'quantity' => $request->quantity,
                    'price' => $request->has('variant_id') ? $variant->price : $product->price,
                    'subtotal' => $request->quantity * ($request->has('variant_id') ? $variant->price : $product->price),
                ]);
            }

            // Update cart totals
            $this->updateCartTotals($cart);

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Item added to cart successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error adding item to cart: ' . $e->getMessage());
        }
    }

    public function updateItem(Request $request, CartItem $item)
    {
        try {
            $request->validate([
                'quantity' => 'required|integer|min:1',
            ]);

            $cart = $request->user()->cart;
            if (!$cart || !$cart->items->contains($item)) {
                return $this->sendError('Item not found in cart.');
            }

            // Check stock availability
            if ($item->variant_id) {
                $variant = ProductVariant::findOrFail($item->variant_id);
                if ($variant->stock_quantity < $request->quantity) {
                    return $this->sendError('Insufficient stock for selected variant.');
                }
                $price = $variant->price;
            } else {
                $product = Product::findOrFail($item->product_id);
                if ($product->stock_quantity < $request->quantity) {
                    return $this->sendError('Insufficient stock for this product.');
                }
                $price = $product->price;
            }

            // Update item
            $item->update([
                'quantity' => $request->quantity,
                'price' => $price,
                'subtotal' => $request->quantity * $price,
            ]);

            // Update cart totals
            $this->updateCartTotals($cart);

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Cart item updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating cart item: ' . $e->getMessage());
        }
    }

    public function removeItem(CartItem $item)
    {
        try {
            $cart = Auth::user()->cart;
            if (!$cart || !$cart->items->contains($item)) {
                return $this->sendError('Item not found in cart.');
            }

            $item->delete();

            // Update cart totals
            $this->updateCartTotals($cart);

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Item removed from cart successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error removing item from cart: ' . $e->getMessage());
        }
    }

    public function clear(Request $request)
    {
        try {
            $cart = $request->user()->cart;
            if ($cart) {
                $cart->items()->delete();
                $this->updateCartTotals($cart);
            }

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Cart cleared successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error clearing cart: ' . $e->getMessage());
        }
    }

    public function applyCoupon(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string',
            ]);

            $cart = $request->user()->cart;
            if (!$cart) {
                return $this->sendError('Cart is empty.');
            }

            // TODO: Implement coupon validation and application logic

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Coupon applied successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error applying coupon: ' . $e->getMessage());
        }
    }

    public function removeCoupon(Request $request)
    {
        try {
            $cart = $request->user()->cart;
            if (!$cart) {
                return $this->sendError('Cart is empty.');
            }

            // TODO: Implement coupon removal logic

            return $this->sendResponse(
                new CartResource($cart->fresh(['items.product', 'items.variant'])),
                'Coupon removed successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error removing coupon: ' . $e->getMessage());
        }
    }

    private function updateCartTotals(Cart $cart)
    {
        $subtotal = $cart->items->sum('subtotal');
        $tax = $subtotal * 0.1; // 10% tax
        $shipping_fee = 10; // Fixed shipping fee
        $discount = 0; // TODO: Calculate discount if coupon is applied

        $cart->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping_fee' => $shipping_fee,
            'discount' => $discount,
            'total' => $subtotal + $tax + $shipping_fee - $discount,
        ]);
    }
} 