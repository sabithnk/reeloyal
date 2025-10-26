<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Business;

class ValidateBusinessType
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('business_type')) {
            $type = $request->business_type;
            
            // Validate business type
            if (!in_array($type, ['standalone', 'retailer', 'distributor', 'brand_hq'])) {
                return response()->json([
                    'message' => 'Invalid business type'
                ], 400);
            }

            // Check if approval is required
            if (in_array($type, ['distributor', 'brand_hq'])) {
                // Set status to pending approval
                $request->merge(['status' => 'pending_approval']);
            }
        }

        return $next($request);
    }
} 