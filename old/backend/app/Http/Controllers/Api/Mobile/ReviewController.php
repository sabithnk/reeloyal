<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Business;
use App\Models\BusinessReview;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewController extends BaseController
{
    /**
     * Display a listing of reviews.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request, Business $business)
    {
        try {
            $query = $business->reviews()
                ->with(['user', 'helpfulUsers'])
                ->withCount('helpfulUsers');

            // Apply filters
            if ($request->has('rating')) {
                $query->where('rating', $request->rating);
            }

            if ($request->has('sort')) {
                switch ($request->sort) {
                    case 'recent':
                        $query->latest();
                        break;
                    case 'helpful':
                        $query->orderBy('helpful_users_count', 'desc');
                        break;
                    case 'rating':
                        $query->orderBy('rating', 'desc');
                        break;
                }
            } else {
                $query->latest();
            }

            $reviews = $query->paginate(15);

            return $this->sendPaginatedResponse(
                ReviewResource::collection($reviews),
                'Reviews retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving reviews: ' . $e->getMessage());
        }
    }

    /**
     * Store a newly created review.
     *
     * @param  \App\Http\Requests\StoreReviewRequest  $request
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreReviewRequest $request, Business $business)
    {
        try {
            $review = $business->reviews()->create([
                'user_id' => Auth::id(),
                'rating' => $request->rating,
                'comment' => $request->comment,
                'images' => $request->hasFile('images') ? $this->uploadImages($request->file('images')) : null,
                'is_anonymous' => $request->is_anonymous ?? false,
                'order_id' => $request->order_id,
                'status' => 'pending'
            ]);

            $review->load(['user', 'helpfulUsers']);

            return $this->sendResponse(
                new ReviewResource($review),
                'Review created successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error creating review: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified review.
     *
     * @param  \App\Models\Business  $business
     * @param  \App\Models\Review  $review
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Business $business, Review $review)
    {
        try {
            $review->load(['user', 'helpfulUsers']);

            return $this->sendResponse(
                new ReviewResource($review),
                'Review retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving review: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified review.
     *
     * @param  \App\Http\Requests\UpdateReviewRequest  $request
     * @param  \App\Models\Business  $business
     * @param  \App\Models\Review  $review
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateReviewRequest $request, Business $business, Review $review)
    {
        try {
            if ($review->user_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to update this review');
            }

            $review->update([
                'rating' => $request->rating,
                'comment' => $request->comment,
                'images' => $request->hasFile('images') ? $this->uploadImages($request->file('images')) : $review->images,
                'is_anonymous' => $request->is_anonymous ?? $review->is_anonymous,
                'status' => 'pending'
            ]);

            $review->load(['user', 'helpfulUsers']);

            return $this->sendResponse(
                new ReviewResource($review),
                'Review updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating review: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified review.
     *
     * @param  \App\Models\Business  $business
     * @param  \App\Models\Review  $review
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Business $business, Review $review)
    {
        try {
            if ($review->user_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to delete this review');
            }

            // Delete associated images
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

    /**
     * Mark a review as helpful.
     *
     * @param  \App\Models\Business  $business
     * @param  \App\Models\Review  $review
     * @return \Illuminate\Http\JsonResponse
     */
    public function markHelpful(Business $business, Review $review)
    {
        try {
            $user = Auth::user();
            
            if ($review->user_id === $user->id) {
                return $this->sendError('You cannot mark your own review as helpful');
            }

            $review->helpfulUsers()->syncWithoutDetaching([$user->id => ['is_helpful' => true]]);

            return $this->sendResponse(
                new ReviewResource($review),
                'Review marked as helpful successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking review as helpful: ' . $e->getMessage());
        }
    }

    /**
     * Mark a review as not helpful.
     *
     * @param  \App\Models\Business  $business
     * @param  \App\Models\Review  $review
     * @return \Illuminate\Http\JsonResponse
     */
    public function markNotHelpful(Business $business, Review $review)
    {
        try {
            $user = Auth::user();
            
            if ($review->user_id === $user->id) {
                return $this->sendError('You cannot mark your own review as not helpful');
            }

            $review->helpfulUsers()->syncWithoutDetaching([$user->id => ['is_helpful' => false]]);

            return $this->sendResponse(
                new ReviewResource($review),
                'Review marked as not helpful successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking review as not helpful: ' . $e->getMessage());
        }
    }

    /**
     * Upload review images.
     *
     * @param  array  $images
     * @return array
     */
    private function uploadImages($images)
    {
        $uploadedImages = [];
        
        foreach ($images as $image) {
            $path = $image->store('reviews', 'public');
            $uploadedImages[] = $path;
        }

        return $uploadedImages;
    }
} 