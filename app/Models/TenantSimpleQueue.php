<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSimpleQueue extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'queue_type'                  => 'string',
        'upload_limit_kbps'            => 'integer',
        'download_limit_kbps'          => 'integer',
        'burst_limit_up_kbps'          => 'integer',
        'burst_limit_down_kbps'        => 'integer',
        'burst_threshold_up_kbps'      => 'integer',
        'burst_threshold_down_kbps'    => 'integer',
        'burst_time_seconds'           => 'integer',
        'priority'                     => 'integer',
        'bytes_up'                     => 'integer',
        'bytes_down'                   => 'integer',
        'is_active'                    => 'boolean',
        'is_disabled_on_mikrotik'      => 'boolean',
        'is_sync_mikrotik'             => 'boolean',
        'stats_refreshed_at'           => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(TenantRouter::class, 'router_id');
    }

    public function ipPool(): BelongsTo
    {
        return $this->belongsTo(TenantIpPool::class, 'ip_pool_id');
    }

    // ─── Accessors ───────────────────────────────────────────────────────────

    /** Human-readable upload limit  e.g. "10M" */
    public function getUploadLimitHumanAttribute(): string
    {
        return self::kbpsToHuman($this->upload_limit_kbps);
    }

    /** Human-readable download limit e.g. "50M" */
    public function getDownloadLimitHumanAttribute(): string
    {
        return self::kbpsToHuman($this->download_limit_kbps);
    }

    /** RouterOS rate-limit string e.g. "10M/50M" */
    public function getRateLimitStringAttribute(): string
    {
        $up   = self::kbpsToHuman($this->upload_limit_kbps);
        $down = self::kbpsToHuman($this->download_limit_kbps);
        return "{$up}/{$down}";
    }

    /** Status badge label */
    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) return 'Disabled';
        if ($this->is_disabled_on_mikrotik) return 'MT Disabled';
        return 'Active';
    }

    public function getStatusColorAttribute(): string
    {
        if (!$this->is_active || $this->is_disabled_on_mikrotik) return 'red';
        return 'green';
    }

    // ─── Static Helpers ──────────────────────────────────────────────────────

    /**
     * Convert Kbps integer to human string: 10240 → "10M", 512 → "512k"
     */
    public static function kbpsToHuman(int $kbps): string
    {
        if ($kbps <= 0) return '0';
        if ($kbps >= 1024 && $kbps % 1024 === 0) {
            return ($kbps / 1024) . 'M';
        }
        return $kbps . 'k';
    }

    /**
     * Parse human string to Kbps: "10M" → 10240, "512k" → 512
     */
    public static function humanToKbps(string $val): int
    {
        $val = trim(strtoupper($val));
        if ($val === '' || $val === '0') return 0;
        if (str_ends_with($val, 'G')) return (int) $val * 1024 * 1024;
        if (str_ends_with($val, 'M')) return (int) $val * 1024;
        if (str_ends_with($val, 'K')) return (int) $val;
        return (int) $val; // assume kbps
    }

    /**
     * Parse "10M/50M" rate-limit string into [up_kbps, down_kbps]
     */
    public static function parseRateLimit(string $rl): array
    {
        $parts = explode('/', trim($rl), 2);
        return [
            'upload_limit_kbps'   => self::humanToKbps($parts[0] ?? '0'),
            'download_limit_kbps' => self::humanToKbps($parts[1] ?? $parts[0] ?? '0'),
        ];
    }

    /** Resolve the speed encoded in a MikroTik queue type name such as UP_80M. */
    public static function speedFromQueueType(string $queueType): int
    {
        if (!preg_match('/(?:^|[_-])(\d+(?:\.\d+)?)([KMG])(?:BPS)?$/i', trim($queueType), $match)) {
            return 0;
        }

        $multiplier = ['K' => 1, 'M' => 1024, 'G' => 1024 * 1024][strtoupper($match[2])] ?? 1;
        return (int) round((float) $match[1] * $multiplier);
    }
}
