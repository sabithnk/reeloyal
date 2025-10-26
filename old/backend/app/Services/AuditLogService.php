<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    public function log(
        string $action,
        string $module,
        ?Model $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'entity_type' => $entity ? get_class($entity) : null,
            'entity_id' => $entity?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'metadata' => $metadata
        ]);
    }

    public function logModelChange(
        Model $model,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null
    ): AuditLog {
        return $this->log(
            $action,
            $this->getModuleFromModel($model),
            $model,
            $oldValues,
            $newValues,
            $metadata
        );
    }

    public function getLogs(
        ?string $module = null,
        ?string $action = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $userId = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $perPage = 20
    ) {
        $query = AuditLog::query();

        if ($module) {
            $query->module($module);
        }

        if ($action) {
            $query->action($action);
        }

        if ($entityType && $entityId) {
            $query->entity($entityType, $entityId);
        }

        if ($userId) {
            $query->user($userId);
        }

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->latest()->paginate($perPage);
    }

    public function getEntityHistory(
        Model $model,
        ?string $action = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $perPage = 20
    ) {
        return $this->getLogs(
            $this->getModuleFromModel($model),
            $action,
            get_class($model),
            $model->getKey(),
            null,
            $startDate,
            $endDate,
            $perPage
        );
    }

    public function getUserActivity(
        int $userId,
        ?string $module = null,
        ?string $action = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $perPage = 20
    ) {
        return $this->getLogs(
            $module,
            $action,
            null,
            null,
            $userId,
            $startDate,
            $endDate,
            $perPage
        );
    }

    private function getModuleFromModel(Model $model): string
    {
        // Extract module name from model class
        $class = class_basename($model);
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
    }
} 