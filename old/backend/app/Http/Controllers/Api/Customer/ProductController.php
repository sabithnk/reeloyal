<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $query = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active');

            // Apply filters
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->has('brand_id')) {
                $query->where('brand_id', $request->brand_id);
            }

            if ($request->has('min_price')) {
                $query->where('price', '>=', $request->min_price);
            }

            if ($request->has('max_price')) {
                $query->where('price', '<=', $request->max_price);
            }

            if ($request->has('rating')) {
                $query->where('average_rating', '>=', $request->rating);
            }

            if ($request->has('in_stock')) {
                $query->where('stock_quantity', '>', 0);
            }

            if ($request->has('on_sale')) {
                $query->where('sale_price', '>', 0);
            }

            // Apply search
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            }

            // Apply sorting
            $sortField = $request->get('sort_by', 'created_at');
            $sortDirection = $request->get('sort_direction', 'desc');

            switch ($sortField) {
                case 'price':
                    $query->orderBy('price', $sortDirection);
                    break;
                case 'rating':
                    $query->orderBy('average_rating', $sortDirection);
                    break;
                case 'popularity':
                    $query->orderBy('view_count', $sortDirection);
                    break;
                default:
                    $query->orderBy($sortField, $sortDirection);
            }

            $products = $query->paginate(12);

            return $this->sendPaginatedResponse(
                ProductResource::collection($products),
                'Products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving products: ' . $e->getMessage());
        }
    }

    public function show(Product $product)
    {
        try {
            // Increment view count
            $product->increment('view_count');

            // Load relationships
            $product->load([
                'category',
                'brand',
                'variants',
                'images',
                'reviews' => function ($query) {
                    $query->latest()->take(5);
                },
            ]);

            // Get related products
            $relatedProducts = Product::where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->take(4)
                ->get();

            return $this->sendResponse([
                'product' => new ProductResource($product),
                'related_products' => ProductResource::collection($relatedProducts),
            ], 'Product retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving product: ' . $e->getMessage());
        }
    }

    public function reviews(Product $product)
    {
        try {
            $reviews = $product->reviews()
                ->with(['user', 'images'])
                ->latest()
                ->paginate(10);

            return $this->sendPaginatedResponse(
                ReviewResource::collection($reviews),
                'Product reviews retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving product reviews: ' . $e->getMessage());
        }
    }

    public function related(Product $product)
    {
        try {
            $relatedProducts = Product::where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->take(8)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($relatedProducts),
                'Related products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving related products: ' . $e->getMessage());
        }
    }

    public function categories()
    {
        try {
            $categories = Category::with(['children', 'products' => function ($query) {
                $query->where('status', 'active')->take(4);
            }])->whereNull('parent_id')->get();

            return $this->sendResponse($categories, 'Categories retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving categories: ' . $e->getMessage());
        }
    }

    public function brands()
    {
        try {
            $brands = DB::table('brands')
                ->select('brands.*', DB::raw('COUNT(products.id) as product_count'))
                ->leftJoin('products', 'brands.id', '=', 'products.brand_id')
                ->where('products.status', 'active')
                ->groupBy('brands.id')
                ->orderBy('product_count', 'desc')
                ->get();

            return $this->sendResponse($brands, 'Brands retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving brands: ' . $e->getMessage());
        }
    }

    public function search(Request $request)
    {
        try {
            $request->validate([
                'query' => 'required|string|min:2',
            ]);

            $products = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active')
                ->where(function ($query) use ($request) {
                    $query->where('name', 'like', "%{$request->query}%")
                        ->orWhere('description', 'like', "%{$request->query}%")
                        ->orWhere('sku', 'like', "%{$request->query}%");
                })
                ->take(10)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($products),
                'Search results retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error searching products: ' . $e->getMessage());
        }
    }

    public function featured()
    {
        try {
            $featuredProducts = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active')
                ->where('is_featured', true)
                ->take(8)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($featuredProducts),
                'Featured products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving featured products: ' . $e->getMessage());
        }
    }

    public function newArrivals()
    {
        try {
            $newArrivals = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->take(8)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($newArrivals),
                'New arrivals retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving new arrivals: ' . $e->getMessage());
        }
    }

    public function bestSellers()
    {
        try {
            $bestSellers = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active')
                ->orderBy('sales_count', 'desc')
                ->take(8)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($bestSellers),
                'Best sellers retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving best sellers: ' . $e->getMessage());
        }
    }

    public function onSale()
    {
        try {
            $onSale = Product::with(['category', 'brand', 'variants', 'images'])
                ->where('status', 'active')
                ->where('sale_price', '>', 0)
                ->orderBy('sale_price', 'asc')
                ->take(8)
                ->get();

            return $this->sendResponse(
                ProductResource::collection($onSale),
                'On sale products retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving on sale products: ' . $e->getMessage());
        }
    }
} 