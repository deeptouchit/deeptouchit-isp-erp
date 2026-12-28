<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantStaffSalaryProfile extends Model
{
    protected $table = 'tenant_staff_salary_profiles';

    protected $guarded = ['id'];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'monthly_allowance' => 'decimal:2',
        'joining_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
