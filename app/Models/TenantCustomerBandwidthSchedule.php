<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class TenantCustomerBandwidthSchedule extends Model
{
    use HasFactory;

    protected $table = 'tenant_customer_bandwidth_schedules';

    protected $fillable = [
        'tenant_id',
        'reseller_id',
        'customer_id',
        'peak_package_id',
        'off_peak_package_id',
        'peak_start_time',
        'peak_end_time',
        'days_of_week',
        'is_active',
        'current_mode',
        'applied_pool',
        'last_applied_at',
        'last_error',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'is_active' => 'boolean',
        'last_applied_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(TenantReseller::class, 'reseller_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(TenantCustomer::class, 'customer_id');
    }

    public function peakPackage(): BelongsTo
    {
        return $this->belongsTo(TenantInternetPackage::class, 'peak_package_id');
    }

    public function offPeakPackage(): BelongsTo
    {
        return $this->belongsTo(TenantInternetPackage::class, 'off_peak_package_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Resolve whether the given moment falls inside the peak window or off-peak window.
     * Supports overnight ranges such as 18:00 -> 02:00.
     *
     * @return 'peak'|'off_peak'
     */
    public function resolveTargetMode(?Carbon $now = null): string
    {
        $now = ($now ?? now())->copy();
        $days = is_array($this->days_of_week) ? array_map('intval', $this->days_of_week) : [];

        // ISO day: 1 = Monday .. 7 = Sunday
        if ($days !== [] && !in_array((int) $now->dayOfWeekIso, $days, true)) {
            return 'off_peak';
        }

        $current = $now->format('H:i:s');
        $start = strlen((string) $this->peak_start_time) === 5
            ? $this->peak_start_time . ':00'
            : (string) $this->peak_start_time;
        $end = strlen((string) $this->peak_end_time) === 5
            ? $this->peak_end_time . ':00'
            : (string) $this->peak_end_time;

        if ($start === $end) {
            return 'peak';
        }

        if ($start < $end) {
            return ($current >= $start && $current < $end) ? 'peak' : 'off_peak';
        }

        // Overnight window (e.g. 20:00 -> 06:00)
        return ($current >= $start || $current < $end) ? 'peak' : 'off_peak';
    }

    public function packageForMode(string $mode): ?TenantInternetPackage
    {
        return $mode === 'peak' ? $this->peakPackage : $this->offPeakPackage;
    }

    public function formattedDays(): string
    {
        $days = is_array($this->days_of_week) ? array_values(array_unique(array_map('intval', $this->days_of_week))) : [];
        if ($days === [] || count($days) === 7) {
            return __('Every Day');
        }

        $labels = [
            1 => __('Mon'),
            2 => __('Tue'),
            3 => __('Wed'),
            4 => __('Thu'),
            5 => __('Fri'),
            6 => __('Sat'),
            7 => __('Sun'),
        ];

        sort($days);

        return implode(', ', array_filter(array_map(fn (int $d) => $labels[$d] ?? null, $days)));
    }
}
