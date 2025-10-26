<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $query = Auth::user()->reviews()
                ->with(['product', 'order'])
                ->latest();

            // Apply filters
            if ($request->has('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            if ($request->has('rating')) {
                $query->where('rating', $request->rating);
            }

            $reviews = $query->paginate(10);

            return $this->sendPaginatedResponse(
                ReviewResource::collection($reviews),
                'Reviews retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving reviews: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'order_id' => 'required|exists:orders,id',
                'rating' => 'required|integer|between:1,5',
                'comment' => 'required|string|max:1000',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|max:2048',
            ]);

            $user = Auth::user();
            $order = Order::findOrFail($request->order_id);

            // Verify order belongs to user and contains the product
            $this->authorize('view', $order);

            if (!$order->items()->where('product_id', $request->product_id)->exists()) {
                return $this->sendError('Product was not purchased in this order');
            }

            // Check if review already exists
            if ($user->reviews()->where('product_id', $request->product_id)
                ->where('order_id', $request->order_id)->exists()) {
                return $this->sendError('You have already reviewed this product for this order');
            }

            // Create review
            $review = $user->reviews()->create([
                'product_id' => $request->product_id,
                'order_id' => $request->order_id,
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);

            // Handle images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $path = $image->store('reviews', 'public');
                    $review->images()->create(['path' => $path]);
                }
            }

            return $this->sendResponse(
                new ReviewResource($review->load(['product', 'order'])),
                'Review created successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error creating review: ' . $e->getMessage());
        }
    }

    public function show(Review $review)
    {
        try {
            $this->authorize('view', $review);

            return $this->sendResponse(
                new ReviewResource($review->load(['product', 'order'])),
                'Review retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving review: ' . $e->getMessage());
        }
    }

    public function update(Request $request, Review $review)
    {
        try {
            $this->authorize('update', $review);

            $request->validate([
                'rating' => 'required|integer|between:1,5',
                'comment' => 'required|string|max:1000',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|max:2048',
            ]);

            $review->update([
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);

            // Handle images
            if ($request->hasFile('images')) {
                // Delete old images
                foreach ($review->images as $image) {
                    Storage::disk('public')->delete($image->path);
                    $image->delete();
                }

                // Upload new images
                foreach ($request->file('images') as $image) {
                    $path = $image->store('reviews', 'public');
                    $review->images()->create(['path' => $path]);
                }
            }

            return $this->sendResponse(
                new ReviewResource($review->load(['product', 'order'])),
                'Review updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating review: ' . $e->getMessage());
        }
    }

    public function destroy(Review $review)
    {
        try {
            $this->authorize('delete', $review);

            // Delete images
            foreach ($review->images as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }

            $review->delete();

            return $this->sendResponse(
                null,
                'Review deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting review: ' . $e->getMessage());
        }
    }

    public function markHelpful(Review $review)
    {
        try {
            $user = Auth::user();

            if ($review->helpfulUsers()->where('user_id', $user->id)->exists()) {
                $review->helpfulUsers()->detach($user->id);
                $message = 'Review marked as not helpful';
            } else {
                $review->helpfulUsers()->attach($user->id);
                $message = 'Review marked as helpful';
            }

            return $this->sendResponse(
                [
                    'helpful_count' => $review->helpfulUsers()->count(),
                    'is_helpful' => $review->helpfulUsers()->where('user_id', $user->id)->exists(),
                ],
                $message
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking review as helpful: ' . $e->getMessage());
        }
    }
} 