<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

class SearchController extends Controller
{
    /**
     * Search products with filters
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['store', 'category'])
            ->when($request->q, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($request->category, function ($query, $categories) {
                $query->whereIn('category_id', explode(',', $categories));
            })
            ->when($request->store, function ($query, $stores) {
                $query->whereIn('store_id', explode(',', $stores));
            })
            ->when($request->min_price, function ($query, $price) {
                $query->where('price', '>=', $price);
            })
            ->when($request->max_price, function ($query, $price) {
                $query->where('price', '<=', $price);
            })
            ->when($request->rating, function ($query, $rating) {
                $query->where('rating', '>=', $rating);
            });

        // Apply sorting
        switch ($request->sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'rating':
                $query->orderBy('rating', 'desc');
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            default:
                // Default sorting by relevance (if search query exists)
                if ($request->q) {
                    $query->orderByRaw("
                        CASE 
                            WHEN name LIKE ? THEN 1
                            WHEN description LIKE ? THEN 2
                            ELSE 3
                        END
                    ", ["%{$request->q}%", "%{$request->q}%"]);
                }
                $query->orderBy('created_at', 'desc');
        }

        $products = $query->paginate(12);

        return Response::json($products);
    }

    /**
     * Get all categories for search filters
     *
     * @return JsonResponse
     */
    public function categories(): JsonResponse
    {
        $categories = Category::select('id', 'name')
            ->orderBy('name')
            ->get();

        return Response::json($categories);
    }

    /**
     * Get all stores for search filters
     *
     * @return JsonResponse
     */
    public function stores(): JsonResponse
    {
        $stores = Store::select('id', 'name')
            ->orderBy('name')
            ->get();

        return Response::json($stores);
    }
} 