<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlagReviewRequest;
use App\Http\Requests\ReviewResponseRequest;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Business;
use App\Models\BusinessReview;
use App\Services\BusinessReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BusinessReviewController extends Controller
{
    protected $reviewService;

    public function __construct(BusinessReviewService $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    /**
     * Get list of reviews for a business
     */
    public function index(Request $request, Business $business)
    {
        $query = $business->reviews()
            ->with(['user', 'helpfulVotes'])
            ->withCount('helpfulVotes');

        // Apply filters
        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->has('verified')) {
            $query->where('is_verified', $request->verified);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $reviews = $query->paginate($request->get('per_page', 15));

        return ReviewResource::collection($reviews);
    }

    /**
     * Get review details
     */
    public function show(Business $business, BusinessReview $review)
    {
        $review->load(['user', 'helpfulVotes', 'images']);

        return new ReviewResource($review);
    }

    /**
     * Update review status
     */
    public function updateStatus(Request $request, Business $business, BusinessReview $review)
    {
        $request->validate([
            'status' => 'required|string|in:pending,approved,rejected'
        ]);

        $review->update(['status' => $request->status]);

        return new ReviewResource($review);
    }

    /**
     * Delete a review
     */
    public function destroy(Business $business, BusinessReview $review)
    {
        // Delete associated images
        foreach ($review->images as $image) {
            Storage::disk('public')->delete($image->path);
            $image->delete();
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted successfully']);
    }

    /**
     * Flag a review
     */
    public function flag(Request $request, Business $business, BusinessReview $review)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string|max:1000'
        ]);

        $review->reports()->create([
            'user_id' => auth()->id(),
            'reason' => $request->reason,
            'details' => $request->details,
            'status' => 'pending'
        ]);

        return response()->json(['message' => 'Review flagged successfully']);
    }

    /**
     * Respond to a review
     */
    public function respond(Request $request, Business $business, BusinessReview $review)
    {
        $request->validate([
            'response' => 'required|string|max:1000'
        ]);

        $review->update([
            'response' => $request->response,
            'responded_at' => now()
        ]);

        return new ReviewResource($review);
    }

    /**
     * Mark a review as helpful
     */
    public function markHelpful(Business $business, BusinessReview $review)
    {
        $user = auth()->user();

        // Check if user has already voted
        $existingVote = $review->helpfulVotes()
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            if ($existingVote->is_helpful) {
                $existingVote->delete();
                $message = 'Helpful vote removed';
            } else {
                $existingVote->update(['is_helpful' => true]);
                $message = 'Review marked as helpful';
            }
        } else {
            $review->helpfulVotes()->create([
                'user_id' => $user->id,
                'is_helpful' => true
            ]);
            $message = 'Review marked as helpful';
        }

        $review->load(['user', 'helpfulVotes']);

        return new ReviewResource($review);
    }

    /**
     * Mark a review as not helpful
     */
    public function markNotHelpful(Business $business, BusinessReview $review)
    {
        $user = auth()->user();

        // Check if user has already voted
        $existingVote = $review->helpfulVotes()
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            if (!$existingVote->is_helpful) {
                $existingVote->delete();
                $message = 'Not helpful vote removed';
            } else {
                $existingVote->update(['is_helpful' => false]);
                $message = 'Review marked as not helpful';
            }
        } else {
            $review->helpfulVotes()->create([
                'user_id' => $user->id,
                'is_helpful' => false
            ]);
            $message = 'Review marked as not helpful';
        }

        $review->load(['user', 'helpfulVotes']);

        return new ReviewResource($review);
    }
} 