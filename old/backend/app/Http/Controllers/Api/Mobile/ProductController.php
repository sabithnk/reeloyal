<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\ProductResource;
use App\Models\Business;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends BaseController
{
    /**
     * List business products
     */
    public function index(Request $request, Business $business)
    {
        try {
            $query = $business->products()
                ->with(['category', 'variants', 'reviews'])
                ->where('is_active', true);

            // Apply filters
            if ($request->has('category')) {
                $query->where('category_id', $request->category);
            }

            if ($request->has('min_price')) {
                $query->where('price', '>=', $request->min_price);
            }

            if ($request->has('max_price')) {
                $query->where('price', '<=', $request->max_price);
            }

            if ($request->has('in_stock')) {
                $query->where('stock_quantity', '>', 0);
            }

            // Apply sorting
            if ($request->has('sort')) {
                switch ($request->sort) {
                    case 'price_asc':
                        $query->orderBy('price', 'asc');
                        break;
                    case 'price_desc':
                        $query->orderBy('price', 'desc');
                        break;
                    case 'newest':
                        $query->latest();
                        break;
                    case 'popular':
                        $query->withCount('orders')
                            ->orderBy('orders_count', 'desc');
                        break;
                    case 'rating':
                        $query->withAvg('reviews', 'rating')
                            ->orderBy('reviews_avg_rating', 'desc');
                        break;
                }
            } else {
                $query->latest();
            }

            $products = $query->paginate(20);

            return $this->sendPaginatedResponse(
                ProductResource::collection($products),
                'Products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving products: ' . $e->getMessage());
        }
    }

    /**
     * Show product details
     */
    public function show(Business $business, Product $product)
    {
        try {
            if (!$product->is_active) {
                return $this->sendNotFoundError('Product not found');
            }

            $product->load(['category', 'variants', 'reviews' => function ($query) {
                $query->with('user')
                    ->latest()
                    ->take(5);
            }]);

            return $this->sendResponse(
                new ProductResource($product),
                'Product retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving product: ' . $e->getMessage());
        }
    }

    /**
     * Get product categories
     */
    public function categories(Business $business)
    {
        try {
            $categories = Cache::remember("business.{$business->id}.product_categories", 3600, function () use ($business) {
                return $business->productCategories()
                    ->withCount(['products' => function ($query) {
                        $query->where('is_active', true);
                    }])
                    ->get();
            });

            return $this->sendResponse(
                $categories,
                'Product categories retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving product categories: ' . $e->getMessage());
        }
    }

    /**
     * Get featured products
     */
    public function featured(Business $business)
    {
        try {
            $featuredProducts = Cache::remember("business.{$business->id}.featured_products", 3600, function () use ($business) {
                return $business->products()
                    ->with(['category', 'variants', 'reviews'])
                    ->where('is_active', true)
                    ->where('is_featured', true)
                    ->latest()
                    ->take(10)
                    ->get();
            });

            return $this->sendResponse(
                ProductResource::collection($featuredProducts),
                'Featured products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving featured products: ' . $e->getMessage());
        }
    }

    /**
     * Search products
     */
    public function search(Request $request, Business $business)
    {
        try {
            $query = $business->products()
                ->with(['category', 'variants', 'reviews'])
                ->where('is_active', true);

            if ($request->has('q')) {
                $searchTerm = $request->q;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('description', 'like', "%{$searchTerm}%")
                        ->orWhere('sku', 'like', "%{$searchTerm}%");
                });
            }

            $products = $query->paginate(20);

            return $this->sendPaginatedResponse(
                ProductResource::collection($products),
                'Search results retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error searching products: ' . $e->getMessage());
        }
    }
} 