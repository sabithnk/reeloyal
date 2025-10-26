<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\ProductResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\CampaignResource;
use App\Models\Product;
use App\Models\User;
use App\Models\Post;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends BaseController
{
    public function search(Request $request)
    {
        try {
            $query = $request->input('query');
            $type = $request->input('type', 'all');
            $filters = $request->input('filters', []);
            $sort = $request->input('sort', 'relevance');
            $perPage = $request->input('per_page', 20);

            $results = [];

            if ($type === 'all' || $type === 'products') {
                $results['products'] = $this->searchProducts($query, $filters, $sort, $perPage);
            }

            if ($type === 'all' || $type === 'users') {
                $results['users'] = $this->searchUsers($query, $filters, $sort, $perPage);
            }

            if ($type === 'all' || $type === 'posts') {
                $results['posts'] = $this->searchPosts($query, $filters, $sort, $perPage);
            }

            if ($type === 'all' || $type === 'campaigns') {
                $results['campaigns'] = $this->searchCampaigns($query, $filters, $sort, $perPage);
            }

            return $this->sendResponse(
                $results,
                'Search results retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error performing search: ' . $e->getMessage());
        }
    }

    protected function searchProducts($query, $filters, $sort, $perPage)
    {
        $products = Product::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%");
            })
            ->where('status', 'active');

        // Apply filters
        if (isset($filters['category'])) {
            $products->where('category_id', $filters['category']);
        }

        if (isset($filters['brand'])) {
            $products->where('brand_id', $filters['brand']);
        }

        if (isset($filters['price_min'])) {
            $products->where('price', '>=', $filters['price_min']);
        }

        if (isset($filters['price_max'])) {
            $products->where('price', '<=', $filters['price_max']);
        }

        if (isset($filters['rating'])) {
            $products->where('average_rating', '>=', $filters['rating']);
        }

        // Apply sorting
        switch ($sort) {
            case 'price_asc':
                $products->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $products->orderBy('price', 'desc');
                break;
            case 'rating':
                $products->orderBy('average_rating', 'desc');
                break;
            case 'newest':
                $products->orderBy('created_at', 'desc');
                break;
            default:
                $products->orderBy(DB::raw("MATCH(name, description) AGAINST('{$query}' IN BOOLEAN MODE)"), 'desc');
        }

        return ProductResource::collection($products->paginate($perPage));
    }

    protected function searchUsers($query, $filters, $sort, $perPage)
    {
        $users = User::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhere('username', 'like', "%{$query}%");
            })
            ->where('status', 'active');

        // Apply filters
        if (isset($filters['role'])) {
            $users->where('role', $filters['role']);
        }

        if (isset($filters['is_influencer'])) {
            $users->whereHas('influencerProfile');
        }

        // Apply sorting
        switch ($sort) {
            case 'followers':
                $users->withCount('followers')->orderBy('followers_count', 'desc');
                break;
            case 'posts':
                $users->withCount('posts')->orderBy('posts_count', 'desc');
                break;
            default:
                $users->orderBy('name');
        }

        return UserResource::collection($users->paginate($perPage));
    }

    protected function searchPosts($query, $filters, $sort, $perPage)
    {
        $posts = Post::query()
            ->where(function ($q) use ($query) {
                $q->where('content', 'like', "%{$query}%")
                    ->orWhereHas('tags', function ($q) use ($query) {
                        $q->where('name', 'like', "%{$query}%");
                    });
            })
            ->where('visibility', 'public');

        // Apply filters
        if (isset($filters['user'])) {
            $posts->where('user_id', $filters['user']);
        }

        if (isset($filters['has_media'])) {
            $posts->whereHas('media');
        }

        if (isset($filters['date_from'])) {
            $posts->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $posts->where('created_at', '<=', $filters['date_to']);
        }

        // Apply sorting
        switch ($sort) {
            case 'likes':
                $posts->withCount('likes')->orderBy('likes_count', 'desc');
                break;
            case 'comments':
                $posts->withCount('comments')->orderBy('comments_count', 'desc');
                break;
            default:
                $posts->orderBy('created_at', 'desc');
        }

        return PostResource::collection($posts->paginate($perPage));
    }

    protected function searchCampaigns($query, $filters, $sort, $perPage)
    {
        $campaigns = Campaign::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());

        // Apply filters
        if (isset($filters['brand'])) {
            $campaigns->where('brand_id', $filters['brand']);
        }

        if (isset($filters['type'])) {
            $campaigns->where('type', $filters['type']);
        }

        if (isset($filters['budget_min'])) {
            $campaigns->where('budget', '>=', $filters['budget_min']);
        }

        if (isset($filters['budget_max'])) {
            $campaigns->where('budget', '<=', $filters['budget_max']);
        }

        // Apply sorting
        switch ($sort) {
            case 'budget_asc':
                $campaigns->orderBy('budget', 'asc');
                break;
            case 'budget_desc':
                $campaigns->orderBy('budget', 'desc');
                break;
            case 'newest':
                $campaigns->orderBy('created_at', 'desc');
                break;
            default:
                $campaigns->orderBy('start_date', 'asc');
        }

        return CampaignResource::collection($campaigns->paginate($perPage));
    }

    public function suggestions(Request $request)
    {
        try {
            $query = $request->input('query');
            $type = $request->input('type', 'all');
            $limit = $request->input('limit', 5);

            $suggestions = [];

            if ($type === 'all' || $type === 'products') {
                $suggestions['products'] = Product::where('name', 'like', "%{$query}%")
                    ->where('status', 'active')
                    ->limit($limit)
                    ->pluck('name');
            }

            if ($type === 'all' || $type === 'users') {
                $suggestions['users'] = User::where('name', 'like', "%{$query}%")
                    ->where('status', 'active')
                    ->limit($limit)
                    ->pluck('name');
            }

            if ($type === 'all' || $type === 'tags') {
                $suggestions['tags'] = Tag::where('name', 'like', "%{$query}%")
                    ->limit($limit)
                    ->pluck('name');
            }

            return $this->sendResponse(
                $suggestions,
                'Search suggestions retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving suggestions: ' . $e->getMessage());
        }
    }

    public function trending(Request $request)
    {
        try {
            $type = $request->input('type', 'all');
            $limit = $request->input('limit', 10);

            $trending = [];

            if ($type === 'all' || $type === 'products') {
                $trending['products'] = Product::where('status', 'active')
                    ->orderBy('views', 'desc')
                    ->orderBy('sales_count', 'desc')
                    ->limit($limit)
                    ->get();
            }

            if ($type === 'all' || $type === 'posts') {
                $trending['posts'] = Post::where('visibility', 'public')
                    ->withCount(['likes', 'comments'])
                    ->orderBy('likes_count', 'desc')
                    ->orderBy('comments_count', 'desc')
                    ->limit($limit)
                    ->get();
            }

            if ($type === 'all' || $type === 'tags') {
                $trending['tags'] = Tag::withCount('posts')
                    ->orderBy('posts_count', 'desc')
                    ->limit($limit)
                    ->get();
            }

            if ($type === 'all' || $type === 'campaigns') {
                $trending['campaigns'] = Campaign::where('status', 'active')
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                    ->withCount('influencers')
                    ->orderBy('influencers_count', 'desc')
                    ->limit($limit)
                    ->get();
            }

            return $this->sendResponse(
                $trending,
                'Trending items retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving trending items: ' . $e->getMessage());
        }
    }
} 