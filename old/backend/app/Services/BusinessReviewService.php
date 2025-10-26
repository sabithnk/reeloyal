<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessNotification;
use App\Models\BusinessReview;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BusinessReviewService extends BaseService
{
    public function __construct(BusinessReview $model)
    {
        parent::__construct($model);
    }

    /**
     * Get reviews for a business
     */
    public function getReviews(Business $business, array $filters = []): array
    {
        try {
            $query = $business->reviews()
                ->with(['user', 'order'])
                ->visible();

            if (isset($filters['rating'])) {
                $query->byRating($filters['rating']);
            }

            if (isset($filters['verified'])) {
                $query->verified();
            }

            if (isset($filters['start_date']) && isset($filters['end_date'])) {
                $query->byDateRange($filters['start_date'], $filters['end_date']);
            }

            $reviews = $query->latest()->paginate($filters['per_page'] ?? 10);

            return [
                'reviews' => $reviews->items(),
                'pagination' => [
                    'total' => $reviews->total(),
                    'per_page' => $reviews->perPage(),
                    'current_page' => $reviews->currentPage(),
                    'last_page' => $reviews->lastPage()
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get business reviews', [
                'business_id' => $business->id,
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create a review
     */
    public function createReview(Business $business, array $data)
    {
        try {
            DB::beginTransaction();

            $review = BusinessReview::create([
                'business_id' => $business->id,
                'user_id' => $data['user_id'],
                'order_id' => $data['order_id'] ?? null,
                'rating' => $data['rating'],
                'review_text' => $data['review_text'] ?? null,
                'rating_categories' => $data['rating_categories'] ?? null,
                'images' => $data['images'] ?? null,
                'is_verified_purchase' => isset($data['order_id']),
                'is_helpful' => false,
                'helpful_count' => 0,
                'is_visible' => true,
                'is_flagged' => false
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'new_review',
                'title' => 'New Review Received',
                'content' => "A new review has been submitted for your business.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'rating' => $review->rating,
                    'user_id' => $review->user_id,
                    'created_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update a review
     */
    public function updateReview(BusinessReview $review, array $data)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'rating' => $data['rating'] ?? $review->rating,
                'review_text' => $data['review_text'] ?? $review->review_text,
                'rating_categories' => $data['rating_categories'] ?? $review->rating_categories,
                'images' => $data['images'] ?? $review->images
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_updated',
                'title' => 'Review Updated',
                'content' => "A review has been updated.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'rating' => $review->rating,
                    'user_id' => $review->user_id,
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete a review
     */
    public function deleteReview(BusinessReview $review)
    {
        try {
            DB::beginTransaction();

            // Delete review images
            if ($review->images) {
                foreach ($review->images as $image) {
                    Storage::delete($image);
                }
            }

            $review->delete();

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_deleted',
                'title' => 'Review Deleted',
                'content' => "A review has been deleted.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'deleted_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Flag a review
     */
    public function flagReview(BusinessReview $review, string $reason)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'is_flagged' => true,
                'flag_reason' => $reason,
                'flagged_at' => now()
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_flagged',
                'title' => 'Review Flagged',
                'content' => "A review has been flagged for review.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'flag_reason' => $reason,
                    'flagged_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error flagging review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Unflag a review
     */
    public function unflagReview(BusinessReview $review)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'is_flagged' => false,
                'flag_reason' => null,
                'flagged_at' => null
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_unflagged',
                'title' => 'Review Unflagged',
                'content' => "A review has been unflagged.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'unflagged_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error unflagging review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Respond to a review
     */
    public function respondToReview(BusinessReview $review, string $response)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'business_response' => $response,
                'responded_at' => now()
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_responded',
                'title' => 'Review Response Added',
                'content' => "A response has been added to a review.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'response' => $response,
                    'responded_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error responding to review: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update review response
     */
    public function updateReviewResponse(BusinessReview $review, string $response)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'business_response' => $response,
                'responded_at' => now()
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_response_updated',
                'title' => 'Review Response Updated',
                'content' => "A review response has been updated.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'response' => $response,
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating review response: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete review response
     */
    public function deleteReviewResponse(BusinessReview $review)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'business_response' => null,
                'responded_at' => null
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_response_deleted',
                'title' => 'Review Response Deleted',
                'content' => "A review response has been deleted.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'deleted_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting review response: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Mark review as helpful
     */
    public function markReviewAsHelpful(BusinessReview $review)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'is_helpful' => true,
                'helpful_count' => $review->helpful_count + 1
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_helpful',
                'title' => 'Review Marked as Helpful',
                'content' => "A review has been marked as helpful.",
                'priority' => 'low',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'helpful_count' => $review->helpful_count,
                    'marked_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error marking review as helpful: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Mark review as not helpful
     */
    public function markReviewAsNotHelpful(BusinessReview $review)
    {
        try {
            DB::beginTransaction();

            $review->update([
                'is_helpful' => false,
                'helpful_count' => max(0, $review->helpful_count - 1)
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $review->business_id,
                'type' => 'review_not_helpful',
                'title' => 'Review Marked as Not Helpful',
                'content' => "A review has been marked as not helpful.",
                'priority' => 'low',
                'status' => 'sent',
                'data' => [
                    'review_id' => $review->id,
                    'user_id' => $review->user_id,
                    'helpful_count' => $review->helpful_count,
                    'marked_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $review;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error marking review as not helpful: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get business rating statistics
     */
    public function getBusinessRatingStats(Business $business): array
    {
        try {
            $reviews = $business->reviews()->visible();
            
            $totalReviews = $reviews->count();
            $averageRating = $reviews->avg('rating') ?? 0;
            
            $ratingDistribution = $reviews->selectRaw('rating, COUNT(*) as count')
                ->groupBy('rating')
                ->orderBy('rating', 'desc')
                ->pluck('count', 'rating')
                ->toArray();

            return [
                'total_reviews' => $totalReviews,
                'average_rating' => round($averageRating, 1),
                'rating_distribution' => $ratingDistribution,
                'verified_reviews' => $reviews->where('is_verified_purchase', true)->count(),
                'recent_reviews' => $reviews->where('created_at', '>=', now()->subDays(30))->count()
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get business rating stats', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 