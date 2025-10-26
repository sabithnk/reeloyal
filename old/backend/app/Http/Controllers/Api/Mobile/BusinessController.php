<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BusinessController extends BaseController
{
    /**
     * Display a listing of businesses.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $query = Business::query()
                ->with(['categories', 'operatingHours', 'loyaltyProgram'])
                ->where('status', 'active');

            // Apply filters
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('category')) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('id', $request->category);
                });
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Apply sorting
            $sortBy = $request->sort_by ?? 'created_at';
            $sortOrder = $request->sort_order ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Cache the results for 1 hour
            $businesses = Cache::remember('businesses.list', 3600, function () use ($query) {
                return $query->paginate(15);
            });

            return $this->sendPaginatedResponse(
                BusinessResource::collection($businesses),
                'Businesses retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving businesses: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified business.
     *
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Business $business)
    {
        try {
            $business->load([
                'categories',
                'operatingHours',
                'loyaltyProgram',
                'products' => function ($query) {
                    $query->where('is_active', true)
                        ->with(['category', 'variants', 'reviews']);
                },
                'reviews' => function ($query) {
                    $query->with('user')
                        ->orderBy('created_at', 'desc')
                        ->take(5);
                }
            ]);

            return $this->sendResponse(
                new BusinessResource($business),
                'Business retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving business: ' . $e->getMessage());
        }
    }

    /**
     * Get business categories.
     *
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function categories(Business $business)
    {
        try {
            $categories = Cache::remember("business.{$business->id}.categories", 3600, function () use ($business) {
                return $business->categories()
                    ->withCount('products')
                    ->get();
            });

            return $this->sendResponse(
                $categories,
                'Business categories retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving business categories: ' . $e->getMessage());
        }
    }

    /**
     * Get business operating hours.
     *
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function operatingHours(Business $business)
    {
        try {
            $operatingHours = Cache::remember("business.{$business->id}.operating_hours", 3600, function () use ($business) {
                return $business->operatingHours()
                    ->orderBy('day')
                    ->get();
            });

            return $this->sendResponse(
                $operatingHours,
                'Business operating hours retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving business operating hours: ' . $e->getMessage());
        }
    }

    /**
     * Get business loyalty program.
     *
     * @param  \App\Models\Business  $business
     * @return \Illuminate\Http\JsonResponse
     */
    public function loyaltyProgram(Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $loyaltyProgram = Cache::remember("business.{$business->id}.loyalty_program", 3600, function () use ($business) {
                return $business->loyaltyProgram()
                    ->with(['tiers', 'rewards'])
                    ->first();
            });

            return $this->sendResponse(
                $loyaltyProgram,
                'Business loyalty program retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving business loyalty program: ' . $e->getMessage());
        }
    }

    /**
     * Search businesses
     */
    public function search(Request $request)
    {
        try {
            $request->validate([
                'query' => 'required|string|min:2',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'radius' => 'nullable|numeric|min:1|max:50', // in kilometers
                'category' => 'nullable|exists:business_categories,id',
                'type' => 'nullable|string|in:retail,service,restaurant,other'
            ]);

            $query = Business::query();

            // Search by name, description, or location
            $searchQuery = $request->query;
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%")
                    ->orWhere('city', 'like', "%{$searchQuery}%")
                    ->orWhere('state', 'like', "%{$searchQuery}%");
            });

            // Filter by category
            if ($request->has('category')) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('id', $request->category);
                });
            }

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Filter by location if coordinates are provided
            if ($request->has(['latitude', 'longitude', 'radius'])) {
                $query->whereRaw("
                    ST_Distance_Sphere(
                        point(longitude, latitude),
                        point(?, ?)
                    ) <= ?
                ", [
                    $request->longitude,
                    $request->latitude,
                    $request->radius * 1000 // Convert km to meters
                ]);
            }

            // Load relationships
            $query->with(['categories', 'operating_hours']);

            // Get results
            $businesses = $query->paginate($request->get('per_page', 15));

            return $this->sendPaginatedResponse(
                BusinessResource::collection($businesses),
                'Businesses search results retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Failed to search businesses: ' . $e->getMessage());
        }
    }

    /**
     * Get nearby businesses
     */
    public function nearby(Request $request)
    {
        try {
            $request->validate([
                'latitude' => 'required|numeric',
                'longitude' => 'required|numeric',
                'radius' => 'required|numeric|min:1|max:50', // in kilometers
                'category' => 'nullable|exists:business_categories,id',
                'type' => 'nullable|string|in:retail,service,restaurant,other'
            ]);

            $query = Business::query();

            // Filter by location
            $query->whereRaw("
                ST_Distance_Sphere(
                    point(longitude, latitude),
                    point(?, ?)
                ) <= ?
            ", [
                $request->longitude,
                $request->latitude,
                $request->radius * 1000 // Convert km to meters
            ]);

            // Filter by category
            if ($request->has('category')) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('id', $request->category);
                });
            }

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Load relationships
            $query->with(['categories', 'operating_hours']);

            // Get results
            $businesses = $query->paginate($request->get('per_page', 15));

            return $this->sendPaginatedResponse(
                BusinessResource::collection($businesses),
                'Nearby businesses retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Failed to retrieve nearby businesses: ' . $e->getMessage());
        }
    }
} 