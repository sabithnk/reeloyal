<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SectionService;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SectionController extends Controller
{
    protected $sectionService;

    public function __construct(SectionService $sectionService)
    {
        $this->sectionService = $sectionService;
    }

    public function index(Request $request)
    {
        $query = Section::query();

        // Apply filters
        if ($request->has('service_type')) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->has('service_type_flag')) {
            $query->where('service_type_flag', $request->service_type_flag);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('dine_in_active')) {
            $query->where('dine_in_active', $request->boolean('dine_in_active'));
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $sections = $query->with(['adminCommission'])->paginate($perPage);

        return response()->json(['sections' => $sections]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'service_type' => 'required|string',
            'service_type_flag' => 'required|string',
            'color' => 'nullable|string|max:7',
            'section_image' => 'nullable|image|max:2048',
            'referral_amount' => 'nullable|numeric|min:0',
            'delivery_charge' => 'nullable|numeric|min:0',
            'near_by_radius' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'dine_in_active' => 'boolean',
            'is_product_details' => 'boolean',
            'admin_commission_id' => 'nullable|exists:admin_commissions,id',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $section = $this->sectionService->create($request->all());

        return response()->json([
            'message' => 'Section created successfully',
            'section' => $section
        ], 201);
    }

    public function show(Section $section)
    {
        $section->load(['adminCommission', 'businesses', 'categories', 'products']);
        return response()->json(['section' => $section]);
    }

    public function update(Request $request, Section $section)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'service_type' => 'sometimes|required|string',
            'service_type_flag' => 'sometimes|required|string',
            'color' => 'nullable|string|max:7',
            'section_image' => 'nullable|image|max:2048',
            'referral_amount' => 'nullable|numeric|min:0',
            'delivery_charge' => 'nullable|numeric|min:0',
            'near_by_radius' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'dine_in_active' => 'boolean',
            'is_product_details' => 'boolean',
            'admin_commission_id' => 'nullable|exists:admin_commissions,id',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $this->sectionService->update($section, $request->all());

        return response()->json([
            'message' => 'Section updated successfully',
            'section' => $section->fresh()
        ]);
    }

    public function destroy(Section $section)
    {
        $this->sectionService->delete($section);
        return response()->json(['message' => 'Section deleted successfully']);
    }

    public function activate(Section $section)
    {
        $this->sectionService->activate($section);
        return response()->json(['message' => 'Section activated successfully']);
    }

    public function deactivate(Section $section)
    {
        $this->sectionService->deactivate($section);
        return response()->json(['message' => 'Section deactivated successfully']);
    }

    public function toggleDineIn(Section $section)
    {
        $this->sectionService->toggleDineIn($section);
        return response()->json(['message' => 'Dine-in status toggled successfully']);
    }

    public function updateSettings(Request $request, Section $section)
    {
        $validator = Validator::make($request->all(), [
            'settings' => 'required|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $this->sectionService->updateSettings($section, $request->settings);

        return response()->json([
            'message' => 'Section settings updated successfully',
            'section' => $section->fresh()
        ]);
    }

    public function getActiveSections()
    {
        $sections = $this->sectionService->getActiveSections();
        return response()->json(['sections' => $sections]);
    }

    public function getSectionsByServiceType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $sections = $this->sectionService->getSectionsByServiceType($request->type);
        return response()->json(['sections' => $sections]);
    }

    public function getSectionsByServiceTypeFlag(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'flag' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $sections = $this->sectionService->getSectionsByServiceTypeFlag($request->flag);
        return response()->json(['sections' => $sections]);
    }

    public function getDineInActiveSections()
    {
        $sections = $this->sectionService->getDineInActiveSections();
        return response()->json(['sections' => $sections]);
    }
} 