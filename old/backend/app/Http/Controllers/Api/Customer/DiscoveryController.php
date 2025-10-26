<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\ProductResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\CampaignResource;
use App\Http\Resources\UserResource;
use App\Models\Product;
use App\Models\Post;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscoveryController extends BaseController
{
    public function recommendations(Request $request)
    {
        try {
            $type = $request->input('type', 'all');
            $limit = $request->input('limit', 10);

            $recommendations = [];

            if ($type === 'all' || $type === 'products') {
                $recommendations['products'] = $this->getProductRecommendations($limit);
            }

            if ($type === 'all' || $type === 'posts') {
                $recommendations['posts'] = $this->getPostRecommendations($limit);
            }

            if ($type === 'all' || $type === 'campaigns') {
                $recommendations['campaigns'] = $this->getCampaignRecommendations($limit);
            }

            if ($type === 'all' || $type === 'users') {
                $recommendations['users'] = $this->getUserRecommendations($limit);
            }

            return $this->sendResponse(
                $recommendations,
                'Recommendations retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving recommendations: ' . $e->getMessage());
        }
    }

    protected function getProductRecommendations($limit)
    {
        $user = auth()->user();

        // Get user's purchase history
        $purchasedCategories = $user->orders()
            ->with('items.product.category')
            ->get()
            ->pluck('items.*.product.category_id')
            ->flatten()
            ->unique();

        // Get user's viewed products
        $viewedCategories = $user->productViews()
            ->with('product.category')
            ->get()
            ->pluck('product.category_id')
            ->unique();

        // Combine categories
        $categories = $purchasedCategories->merge($viewedCategories)->unique();

        // Get recommended products
        $products = Product::where('status', 'active')
            ->whereIn('category_id', $categories)
            ->whereNotIn('id', function ($query) use ($user) {
                $query->select('product_id')
                    ->from('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.user_id', $user->id);
            })
            ->orderBy('average_rating', 'desc')
            ->orderBy('sales_count', 'desc')
            ->limit($limit)
            ->get();

        return ProductResource::collection($products);
    }

    protected function getPostRecommendations($limit)
    {
        $user = auth()->user();

        // Get posts from followed users
        $followedUserIds = $user->following()->pluck('id');

        // Get posts with similar tags to user's interests
        $userTags = $user->posts()
            ->with('tags')
            ->get()
            ->pluck('tags.*.id')
            ->flatten()
            ->unique();

        $posts = Post::where('visibility', 'public')
            ->where(function ($query) use ($followedUserIds, $userTags) {
                $query->whereIn('user_id', $followedUserIds)
                    ->orWhereHas('tags', function ($q) use ($userTags) {
                        $q->whereIn('id', $userTags);
                    });
            })
            ->whereNotIn('user_id', [$user->id])
            ->withCount(['likes', 'comments'])
            ->orderBy('likes_count', 'desc')
            ->orderBy('comments_count', 'desc')
            ->limit($limit)
            ->get();

        return PostResource::collection($posts);
    }

    protected function getCampaignRecommendations($limit)
    {
        $user = auth()->user();

        // Get campaigns matching user's interests
        $userInterests = $user->interests()->pluck('id');

        $campaigns = Campaign::where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->whereHas('brand', function ($query) use ($userInterests) {
                $query->whereIn('category_id', $userInterests);
            })
            ->whereNotIn('id', function ($query) use ($user) {
                $query->select('campaign_id')
                    ->from('campaign_influencer')
                    ->where('influencer_id', $user->id);
            })
            ->withCount('influencers')
            ->orderBy('budget', 'desc')
            ->orderBy('influencers_count', 'desc')
            ->limit($limit)
            ->get();

        return CampaignResource::collection($campaigns);
    }

    protected function getUserRecommendations($limit)
    {
        $user = auth()->user();

        // Get users with similar interests
        $userInterests = $user->interests()->pluck('id');

        // Get users followed by user's followers
        $followerIds = $user->followers()->pluck('id');
        $similarUserIds = User::whereHas('followers', function ($query) use ($followerIds) {
            $query->whereIn('follower_id', $followerIds);
        })->pluck('id');

        $users = User::where('status', 'active')
            ->where('id', '!=', $user->id)
            ->where(function ($query) use ($userInterests, $similarUserIds) {
                $query->whereHas('interests', function ($q) use ($userInterests) {
                    $q->whereIn('id', $userInterests);
                })
                ->orWhereIn('id', $similarUserIds);
            })
            ->whereNotIn('id', function ($query) use ($user) {
                $query->select('following_id')
                    ->from('follows')
                    ->where('follower_id', $user->id);
            })
            ->withCount(['followers', 'posts'])
            ->orderBy('followers_count', 'desc')
            ->orderBy('posts_count', 'desc')
            ->limit($limit)
            ->get();

        return UserResource::collection($users);
    }

    public function explore(Request $request)
    {
        try {
            $category = $request->input('category');
            $limit = $request->input('limit', 20);

            $explore = [];

            // Get trending products in category
            $explore['trending_products'] = Product::where('status', 'active')
                ->when($category, function ($query) use ($category) {
                    $query->where('category_id', $category);
                })
                ->orderBy('views', 'desc')
                ->orderBy('sales_count', 'desc')
                ->limit($limit)
                ->get();

            // Get popular posts in category
            $explore['popular_posts'] = Post::where('visibility', 'public')
                ->when($category, function ($query) use ($category) {
                    $query->whereHas('tags', function ($q) use ($category) {
                        $q->where('category_id', $category);
                    });
                })
                ->withCount(['likes', 'comments'])
                ->orderBy('likes_count', 'desc')
                ->orderBy('comments_count', 'desc')
                ->limit($limit)
                ->get();

            // Get active campaigns in category
            $explore['active_campaigns'] = Campaign::where('status', 'active')
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->when($category, function ($query) use ($category) {
                    $query->whereHas('brand', function ($q) use ($category) {
                        $q->where('category_id', $category);
                    });
                })
                ->withCount('influencers')
                ->orderBy('budget', 'desc')
                ->limit($limit)
                ->get();

            return $this->sendResponse(
                $explore,
                'Explore content retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving explore content: ' . $e->getMessage());
        }
    }

    public function forYou(Request $request)
    {
        try {
            $limit = $request->input('limit', 20);
            $user = auth()->user();

            $forYou = [];

            // Get personalized product recommendations
            $forYou['products'] = $this->getProductRecommendations($limit);

            // Get personalized post recommendations
            $forYou['posts'] = $this->getPostRecommendations($limit);

            // Get personalized campaign recommendations
            $forYou['campaigns'] = $this->getCampaignRecommendations($limit);

            // Get personalized user recommendations
            $forYou['users'] = $this->getUserRecommendations($limit);

            return $this->sendResponse(
                $forYou,
                'For you content retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving for you content: ' . $e->getMessage());
        }
    }
} 