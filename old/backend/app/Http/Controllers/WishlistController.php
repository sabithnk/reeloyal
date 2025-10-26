<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    /**
     * Display a listing of the user's wishlist items.
     */
    public function index(): JsonResponse
    {
        $wishlist = Wishlist::with(['product.store', 'product.images'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(12);

        return response()->json($wishlist);
    }

    /**
     * Add a product to the user's wishlist.
     */
    public function store(Request $request, Product $product): JsonResponse
    {
        // Check if product is already in wishlist
        if (Wishlist::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->exists()) {
            return response()->json([
                'message' => 'Product is already in your wishlist'
            ], 422);
        }

        $wishlist = Wishlist::create([
            'user_id' => Auth::id(),
            'product_id' => $product->id
        ]);

        return response()->json($wishlist, 201);
    }

    /**
     * Remove a product from the user's wishlist.
     */
    public function destroy(Product $product): JsonResponse
    {
        $wishlist = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->first();

        if (!$wishlist) {
            return response()->json([
                'message' => 'Product is not in your wishlist'
            ], 404);
        }

        $wishlist->delete();

        return response()->json(null, 204);
    }

    /**
     * Check if a product is in the user's wishlist.
     */
    public function check(Product $product): JsonResponse
    {
        $exists = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->exists();

        return response()->json(['in_wishlist' => $exists]);
    }

    /**
     * Get the count of items in the user's wishlist.
     */
    public function count(): JsonResponse
    {
        $count = Wishlist::where('user_id', Auth::id())->count();
        return response()->json(['count' => $count]);
    }
} 