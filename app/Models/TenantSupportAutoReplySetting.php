<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSupportAutoReplySetting extends Model
{
    protected $table = 'tenant_support_auto_reply_settings';

    protected $guarded = ['id'];

    protected $hidden = [
        'ai_api_key',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'welcome_enabled' => 'boolean',
        'off_hours_enabled' => 'boolean',
        'keyword_enabled' => 'boolean',
        'keyword_rules' => 'array',
        'ai_enabled' => 'boolean',
        'ai_api_key' => 'encrypted',
        'ai_daily_limit' => 'integer',
        'ai_requests_today' => 'integer',
        'ai_requests_date' => 'date',
        'stop_after_staff_reply' => 'boolean',
        'whatsapp_forward_enabled' => 'boolean',
        'whatsapp_forward_off_hours_only' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isWithinOfficeHours(?Carbon $now = null): bool
    {
        $tz = config('app.timezone') ?: 'Asia/Dhaka';
        $current = ($now ?: Carbon::now($tz))->copy()->setTimezone($tz);
        $time = $current->format('H:i');

        $start = $this->office_start ?: '09:00';
        $end = $this->office_end ?: '21:00';

        if ($start <= $end) {
            return $time >= $start && $time <= $end;
        }

        // Overnight window (e.g. 22:00 to 06:00)
        return $time >= $start || $time <= $end;
    }

    public function getTodayAiUsage(): int
    {
        $tz = config('app.timezone') ?: 'Asia/Dhaka';
        $today = Carbon::now($tz)->toDateString();

        if (! $this->ai_requests_date || $this->ai_requests_date->toDateString() !== $today) {
            return 0;
        }

        return (int) $this->ai_requests_today;
    }

    public function canUseAiToday(): bool
    {
        if (! $this->ai_enabled || blank($this->ai_api_key)) {
            return false;
        }

        $limit = max(1, (int) ($this->ai_daily_limit ?: 200));

        return $this->getTodayAiUsage() < $limit;
    }

    public function incrementAiUsage(): void
    {
        $tz = config('app.timezone') ?: 'Asia/Dhaka';
        $today = Carbon::now($tz)->toDateString();

        if (! $this->ai_requests_date || $this->ai_requests_date->toDateString() !== $today) {
            $this->forceFill([
                'ai_requests_date' => $today,
                'ai_requests_today' => 1,
            ])->saveQuietly();

            return;
        }

        $this->increment('ai_requests_today');
    }
}
