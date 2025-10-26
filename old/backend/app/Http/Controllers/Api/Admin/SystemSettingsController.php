<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\ConfigService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SystemSettingsController extends Controller
{
    private ConfigService $configService;
    private AuditLogService $auditLogService;

    public function __construct(
        ConfigService $configService,
        AuditLogService $auditLogService
    ) {
        $this->configService = $configService;
        $this->auditLogService = $auditLogService;
    }

    public function getConfigurableKeys(): JsonResponse
    {
        $keys = SystemSetting::select('key', 'description', 'data_type', 'is_public', 'is_editable')
            ->distinct()
            ->get();

        return response()->json($keys);
    }

    public function getSetting(string $key): JsonResponse
    {
        $setting = SystemSetting::where('key', $key)->first();

        if (!$setting) {
            return response()->json(['message' => 'Setting not found'], 404);
        }

        $effectiveValue = $this->configService->getSetting($key);
        
        $response = [
            'key' => $key,
            'effective_value' => $effectiveValue,
            'universal_default' => $setting->where('scope_type', 'universal')->first()?->value,
            'global_override' => $setting->where('scope_type', 'global')->first()?->value,
            'country_overrides' => $setting->where('scope_type', 'country')
                ->get(['scope_id', 'value']),
            'region_overrides' => $setting->where('scope_type', 'region')
                ->get(['scope_id', 'value']),
            'plan_values' => $setting->where('scope_type', 'plan')
                ->get(['scope_id', 'value'])
        ];

        return response()->json($response);
    }

    public function updateSetting(Request $request, string $key): JsonResponse
    {
        $request->validate([
            'value' => ['required'],
            'scope_type' => ['required', 'in:global,country,region,plan'],
            'scope_id' => ['required_if:scope_type,country,region,plan', 'integer'],
            'plan_id' => ['required_if:scope_type,plan', 'exists:subscription_plans,id']
        ]);

        $setting = SystemSetting::where('key', $key)->first();

        if (!$setting) {
            return response()->json(['message' => 'Setting not found'], 404);
        }

        if (!$setting->is_editable) {
            return response()->json(['message' => 'This setting cannot be modified'], 403);
        }

        // Validate value based on data type
        $validator = Validator::make(
            ['value' => $request->value],
            ['value' => $this->getValidationRules($setting->data_type)]
        );

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate min/max constraints if set
        if ($setting->min_value || $setting->max_value) {
            $this->validateValueConstraints($request->value, $setting);
        }

        $scopeId = $request->scope_type === 'plan' 
            ? $request->plan_id 
            : $request->scope_id;

        $oldValue = $this->configService->getSetting($key);
        
        $setting = $this->configService->setSetting(
            $key,
            $request->value,
            $request->scope_type,
            $scopeId
        );

        $this->auditLogService->log(
            'update_setting',
            'settings',
            $setting,
            ['old_value' => $oldValue],
            ['new_value' => $request->value]
        );

        return response()->json($setting);
    }

    public function deleteSetting(string $key, string $scopeType, ?int $scopeId = null): JsonResponse
    {
        $setting = SystemSetting::where('key', $key)
            ->where('scope_type', $scopeType)
            ->when($scopeId, fn($query) => $query->where('scope_id', $scopeId))
            ->first();

        if (!$setting) {
            return response()->json(['message' => 'Setting not found'], 404);
        }

        if ($scopeType === 'universal') {
            return response()->json(['message' => 'Universal settings cannot be deleted'], 403);
        }

        $oldValue = $this->configService->getSetting($key);
        
        $this->configService->deleteSetting($key, $scopeType, $scopeId);

        $this->auditLogService->log(
            'delete_setting',
            'settings',
            $setting,
            ['old_value' => $oldValue],
            null
        );

        return response()->json(['message' => 'Setting deleted successfully']);
    }

    private function getValidationRules(string $dataType): array
    {
        return match($dataType) {
            'integer' => ['integer'],
            'float' => ['numeric'],
            'boolean' => ['boolean'],
            'json' => ['array'],
            default => ['string']
        };
    }

    private function validateValueConstraints($value, SystemSetting $setting): void
    {
        if ($setting->min_value && $value < $setting->min_value) {
            throw new \Exception("Value must be greater than or equal to {$setting->min_value}");
        }

        if ($setting->max_value && $value > $setting->max_value) {
            throw new \Exception("Value must be less than or equal to {$setting->max_value}");
        }
    }
} 