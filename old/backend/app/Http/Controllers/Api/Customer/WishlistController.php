<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\ProductResource;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $wishlist = $request->user()->wishlist()->with([
                'items.product',
                'items.product.images',
                'items.product.variants',
            ])->first();

            if (!$wishlist) {
                $wishlist = $request->user()->wishlist()->create();
            }

            return $this->sendResponse([
                'wishlist' => $wishlist,
                'items' => ProductResource::collection($wishlist->items->pluck('product')),
            ], 'Wishlist retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving wishlist: ' . $e->getMessage());
        }
    }

    public function addItem(Request $request)
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
            ]);

            $user = $request->user();
            $wishlist = $user->wishlist()->firstOrCreate();

            // Check if product exists and is active
            $product = Product::findOrFail($request->product_id);
            if ($product->status !== 'active') {
                return $this->sendError('Product is not available.');
            }

            // Check if item already exists in wishlist
            if ($wishlist->items()->where('product_id', $request->product_id)->exists()) {
                return $this->sendError('Product is already in your wishlist.');
            }

            // Add item to wishlist
            $wishlist->items()->create([
                'product_id' => $request->product_id,
            ]);

            return $this->sendResponse(
                ProductResource::collection($wishlist->items->pluck('product')),
                'Item added to wishlist successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error adding item to wishlist: ' . $e->getMessage());
        }
    }

    public function removeItem(WishlistItem $item)
    {
        try {
            $wishlist = Auth::user()->wishlist;
            if (!$wishlist || !$wishlist->items->contains($item)) {
                return $this->sendError('Item not found in wishlist.');
            }

            $item->delete();

            return $this->sendResponse(
                ProductResource::collection($wishlist->items->pluck('product')),
                'Item removed from wishlist successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error removing item from wishlist: ' . $e->getMessage());
        }
    }

    public function clear(Request $request)
    {
        try {
            $wishlist = $request->user()->wishlist;
            if ($wishlist) {
                $wishlist->items()->delete();
            }

            return $this->sendResponse(
                null,
                'Wishlist cleared successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error clearing wishlist: ' . $e->getMessage());
        }
    }

    public function moveToCart(WishlistItem $item)
    {
        try {
            $user = Auth::user();
            $wishlist = $user->wishlist;
            $cart = $user->cart()->firstOrCreate();

            if (!$wishlist || !$wishlist->items->contains($item)) {
                return $this->sendError('Item not found in wishlist.');
            }

            // Check product availability
            $product = $item->product;
            if ($product->status !== 'active') {
                return $this->sendError('Product is not available.');
            }

            if ($product->stock_quantity < 1) {
                return $this->sendError('Product is out of stock.');
            }

            // Add item to cart
            $cart->items()->create([
                'product_id' => $item->product_id,
                'quantity' => 1,
                'price' => $product->price,
                'subtotal' => $product->price,
            ]);

            // Remove item from wishlist
            $item->delete();

            return $this->sendResponse(
                [
                    'cart' => $cart->fresh(['items.product', 'items.variant']),
                    'wishlist' => $wishlist->fresh(['items.product']),
                ],
                'Item moved to cart successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error moving item to cart: ' . $e->getMessage());
        }
    }

    public function moveAllToCart(Request $request)
    {
        try {
            $user = $request->user();
            $wishlist = $user->wishlist;
            $cart = $user->cart()->firstOrCreate();

            if (!$wishlist || $wishlist->items->isEmpty()) {
                return $this->sendError('Wishlist is empty.');
            }

            $movedItems = [];
            $failedItems = [];

            foreach ($wishlist->items as $item) {
                $product = $item->product;

                if ($product->status === 'active' && $product->stock_quantity > 0) {
                    // Add item to cart
                    $cart->items()->create([
                        'product_id' => $item->product_id,
                        'quantity' => 1,
                        'price' => $product->price,
                        'subtotal' => $product->price,
                    ]);

                    $movedItems[] = $product;
                } else {
                    $failedItems[] = $product;
                }
            }

            // Clear wishlist
            $wishlist->items()->delete();

            return $this->sendResponse(
                [
                    'moved_items' => ProductResource::collection(collect($movedItems)),
                    'failed_items' => ProductResource::collection(collect($failedItems)),
                ],
                'Items moved to cart successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error moving items to cart: ' . $e->getMessage());
        }
    }

    public function checkAvailability(WishlistItem $item)
    {
        try {
            $product = $item->product;

            return $this->sendResponse([
                'product_id' => $product->id,
                'name' => $product->name,
                'is_available' => $product->status === 'active',
                'in_stock' => $product->stock_quantity > 0,
                'stock_quantity' => $product->stock_quantity,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
            ], 'Product availability checked successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error checking product availability: ' . $e->getMessage());
        }
    }
} 