<?php

namespace App\Observers;

use App\Models\NetworkAuditLog;
use App\Models\TenantOlt;
use App\Models\TenantRouter;
use Illuminate\Database\Eloquent\Model;

class NetworkAuditObserver
{
    /** @var array<int, string> Noisy telemetry/sync columns that should not flood the audit trail */
    private const IGNORED_COLUMNS = [
        'updated_at',
        'cpu_load',
        'free_memory',
        'total_memory',
        'memory_usage',
        'temperature',
        'uptime',
        'last_sync_at',
        'last_ping_at',
        'last_error',
        'total_onus_count',
        'online_onus_count',
        'offline_onus_count',
        'los_onus_count',
    ];

    /** @var array<int, string> Sensitive columns whose values must never be recorded */
    private const SECRET_COLUMNS = [
        'api_password',
        'password',
        'radius_secret',
        'snmp_community',
        'web_password',
        'telnet_password',
        'license_auth_password',
    ];

    public function created(Model $model): void
    {
        $type = $this->deviceType($model);
        if ($type === null) {
            return;
        }

        $prefix = strtoupper($type);
        $this->safeRecord(
            action: "{$prefix}_CREATED",
            deviceType: $type,
            model: $model,
            summary: "Registered new {$type} '{$model->name}'.",
            metadata: ['ip_address' => $model->ip_address ?? null]
        );
    }

    public function updated(Model $model): void
    {
        $type = $this->deviceType($model);
        if ($type === null) {
            return;
        }

        $changed = array_values(array_diff(
            array_keys($model->getChanges()),
            self::IGNORED_COLUMNS
        ));

        if ($changed === []) {
            return;
        }

        $safeChanges = array_map(
            fn (string $col) => in_array($col, self::SECRET_COLUMNS, true) ? "{$col} [REDACTED]" : $col,
            $changed
        );

        $prefix = strtoupper($type);
        $this->safeRecord(
            action: "{$prefix}_UPDATED",
            deviceType: $type,
            model: $model,
            summary: "Updated {$type} '{$model->name}' (" . implode(', ', $safeChanges) . ').',
            metadata: ['changed_fields' => $safeChanges]
        );
    }

    public function deleted(Model $model): void
    {
        $type = $this->deviceType($model);
        if ($type === null) {
            return;
        }

        $prefix = strtoupper($type);
        $this->safeRecord(
            action: "{$prefix}_DELETED",
            deviceType: $type,
            model: $model,
            summary: "Deleted {$type} '{$model->name}'.",
            metadata: ['ip_address' => $model->ip_address ?? null]
        );
    }

    private function deviceType(Model $model): ?string
    {
        return match (true) {
            $model instanceof TenantRouter => 'router',
            $model instanceof TenantOlt => 'olt',
            default => null,
        };
    }

    private function safeRecord(string $action, string $deviceType, Model $model, string $summary, array $metadata): void
    {
        try {
            NetworkAuditLog::record(
                action: $action,
                deviceType: $deviceType,
                deviceName: $model->name ?? null,
                status: 'success',
                summary: $summary,
                tenantId: $model->tenant_id !== null ? (int) $model->tenant_id : null,
                deviceId: $model->id !== null ? (int) $model->id : null,
                metadata: $metadata
            );
        } catch (\Throwable) {
            // Never block router/OLT writes if audit logging fails
        }
    }
}
