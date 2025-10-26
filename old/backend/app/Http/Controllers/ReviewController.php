<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Display a listing of the reviews for a product.
     */
    public function index(Request $request, Product $product): JsonResponse
    {
        $query = $product->reviews()
            ->with('user')
            ->approved()
            ->when($request->verified, function ($query) {
                $query->verified();
            })
            ->when($request->rating, function ($query, $rating) {
                $query->where('rating', $rating);
            });

        // Apply sorting
        switch ($request->sort) {
            case 'helpful':
                $query->mostHelpful();
                break;
            case 'latest':
                $query->latest();
                break;
            default:
                $query->latest();
        }

        $reviews = $query->paginate(10);
        return response()->json($reviews);
    }

    /**
     * Store a newly created review in storage.
     */
    public function store(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'images.*' => 'nullable|image|max:2048'
        ]);

        // Check if user has already reviewed this product
        if ($product->reviews()->where('user_id', Auth::id())->exists()) {
            return response()->json([
                'message' => 'You have already reviewed this product'
            ], 422);
        }

        // Check if user has purchased the product
        $hasPurchased = $product->orders()
            ->whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })
            ->where('user_id', Auth::id())
            ->where('status', 'completed')
            ->exists();

        $validated['user_id'] = Auth::id();
        $validated['product_id'] = $product->id;
        $validated['is_verified_purchase'] = $hasPurchased;
        $validated['is_approved'] = !$hasPurchased; // Auto-approve verified purchase reviews

        // Handle image uploads
        if ($request->hasFile('images')) {
            $images = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $images[] = $path;
            }
            $validated['images'] = $images;
        }

        $review = Review::create($validated);

        // Update product rating
        $product->updateRating();

        return response()->json($review, 201);
    }

    /**
     * Update the specified review in storage.
     */
    public function update(Request $request, Review $review): JsonResponse
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating' => 'integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'images.*' => 'nullable|image|max:2048'
        ]);

        // Handle image uploads
        if ($request->hasFile('images')) {
            // Delete old images
            if ($review->images) {
                foreach ($review->images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }

            $images = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $images[] = $path;
            }
            $validated['images'] = $images;
        }

        $review->update($validated);

        // Update product rating
        $review->product->updateRating();

        return response()->json($review);
    }

    /**
     * Remove the specified review from storage.
     */
    public function destroy(Review $review): JsonResponse
    {
        $this->authorize('delete', $review);

        // Delete review images
        if ($review->images) {
            foreach ($review->images as $image) {
                Storage::disk('public')->delete($image);
            }
        }

        $review->delete();

        // Update product rating
        $review->product->updateRating();

        return response()->json(null, 204);
    }

    /**
     * Mark a review as helpful.
     */
    public function markHelpful(Review $review): JsonResponse
    {
        $review->markAsHelpful();
        return response()->json($review);
    }

    /**
     * Unmark a review as helpful.
     */
    public function unmarkHelpful(Review $review): JsonResponse
    {
        $review->unmarkAsHelpful();
        return response()->json($review);
    }

    /**
     * Approve a review.
     */
    public function approve(Review $review): JsonResponse
    {
        $this->authorize('approve', $review);
        
        $review->update(['is_approved' => true]);
        return response()->json($review);
    }

    /**
     * Reject a review.
     */
    public function reject(Review $review): JsonResponse
    {
        $this->authorize('approve', $review);
        
        $review->update(['is_approved' => false]);
        return response()->json($review);
    }
} 