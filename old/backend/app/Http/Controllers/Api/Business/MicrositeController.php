<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Models\Microsite;
use App\Services\MicrositeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MicrositeController extends Controller
{
    protected $micrositeService;

    public function __construct(MicrositeService $micrositeService)
    {
        $this->micrositeService = $micrositeService;
        $this->middleware('auth:api');
    }

    /**
     * Get all microsites for a business
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'per_page' => 'sometimes|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $microsites = Microsite::where('business_id', $request->user()->business_id)
            ->with(['user'])
            ->paginate($request->input('per_page', 15));

        return response()->json($microsites);
    }

    /**
     * Create a new microsite
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:microsites,slug',
            'description' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'template' => 'nullable|string|max:50',
            'theme' => 'nullable|string|in:light,dark',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
            'settings' => 'nullable|array',
            'meta_data' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $microsite = $this->micrositeService->create(
            $request->all(),
            $request->user()->business_id,
            $request->user()->id
        );

        return response()->json($microsite, 201);
    }

    /**
     * Get a specific microsite
     */
    public function show(Microsite $microsite)
    {
        $this->authorize('view', $microsite);
        return response()->json($microsite->load(['user']));
    }

    /**
     * Update a microsite
     */
    public function update(Request $request, Microsite $microsite)
    {
        $this->authorize('update', $microsite);

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:microsites,slug,' . $microsite->id,
            'description' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'template' => 'nullable|string|max:50',
            'theme' => 'nullable|string|in:light,dark',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
            'settings' => 'nullable|array',
            'meta_data' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $microsite = $this->micrositeService->update($microsite, $request->all());
        return response()->json($microsite);
    }

    /**
     * Delete a microsite
     */
    public function destroy(Microsite $microsite)
    {
        $this->authorize('delete', $microsite);
        $microsite->delete();
        return response()->json(null, 204);
    }

    /**
     * Get microsite analytics
     */
    public function analytics(Request $request, Microsite $microsite)
    {
        $this->authorize('view', $microsite);

        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'event_type' => 'nullable|string|in:page_view,click,form_submit,download',
            'page_path' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $analytics = $this->micrositeService->getAnalytics($microsite, $request->all());
        return response()->json($analytics);
    }
} 