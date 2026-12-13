<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantCustomerTrafficMonthly extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['billing_month' => 'date', 'aggregated_at' => 'datetime'];
}
