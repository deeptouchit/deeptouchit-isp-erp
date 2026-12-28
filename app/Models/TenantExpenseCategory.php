<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantExpenseCategory extends Model
{
    use HasFactory;

    protected $table = 'tenant_expense_categories';

    protected $fillable = [
        'tenant_id',
        'reseller_id',
        'name',
        'type',
        'code',
        'monthly_budget',
        'is_active',
        'icon',
        'description',
    ];

    protected $casts = [
        'monthly_budget' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TenantExpenseTransaction::class, 'category_id');
    }

    /**
     * Pre-populate standard ISP Chart of Accounts for a new tenant
     */
    public static function seedDefaultCategories(int $tenantId, ?int $resellerId = null): void
    {
        $defaults = [
            // Simple, practical everyday ISP operating expense heads
            ['name' => 'Bazar / Household Expense', 'type' => 'EXPENSE', 'code' => 'EXP-01', 'monthly_budget' => 0.00, 'icon' => 'fa-basket-shopping'],
            ['name' => 'Staff Salary & Allowances', 'type' => 'EXPENSE', 'code' => 'EXP-02', 'monthly_budget' => 0.00, 'icon' => 'fa-users-gear'],
            ['name' => 'Office Rent', 'type' => 'EXPENSE', 'code' => 'EXP-03', 'monthly_budget' => 0.00, 'icon' => 'fa-building'],
            ['name' => 'Office Expense', 'type' => 'EXPENSE', 'code' => 'EXP-04', 'monthly_budget' => 0.00, 'icon' => 'fa-mug-hot'],
            ['name' => 'Electricity & Generator', 'type' => 'EXPENSE', 'code' => 'EXP-05', 'monthly_budget' => 0.00, 'icon' => 'fa-bolt'],
            ['name' => 'Upstream Bill', 'type' => 'EXPENSE', 'code' => 'EXP-06', 'monthly_budget' => 0.00, 'icon' => 'fa-network-wired'],
            ['name' => 'Maintenance & Hardware', 'type' => 'EXPENSE', 'code' => 'EXP-07', 'monthly_budget' => 0.00, 'icon' => 'fa-screwdriver-wrench'],
            ['name' => 'Marketing & Conveyance', 'type' => 'EXPENSE', 'code' => 'EXP-08', 'monthly_budget' => 0.00, 'icon' => 'fa-bullhorn'],

            // Simple direct income heads
            ['name' => 'New Connection Fee', 'type' => 'INCOME', 'code' => 'INC-01', 'monthly_budget' => 0.00, 'icon' => 'fa-plug-circle-bolt'],
            ['name' => 'Router / ONU Sales', 'type' => 'INCOME', 'code' => 'INC-02', 'monthly_budget' => 0.00, 'icon' => 'fa-microchip'],
            ['name' => 'Other Income', 'type' => 'INCOME', 'code' => 'INC-03', 'monthly_budget' => 0.00, 'icon' => 'fa-hand-holding-dollar'],
        ];

        foreach ($defaults as $d) {
            $existsQuery = self::query()
                ->where('tenant_id', $tenantId)
                ->where('type', $d['type'])
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($d['name'])]);

            if ($resellerId === null) {
                $existsQuery->whereNull('reseller_id');
            } else {
                $existsQuery->where('reseller_id', $resellerId);
            }

            if ($existsQuery->exists()) {
                continue;
            }

            self::create(array_merge($d, [
                'tenant_id' => $tenantId,
                'reseller_id' => $resellerId,
                'is_active' => true,
            ]));
        }
    }

    public static function nextCode(int $tenantId, string $type, ?int $resellerId = null): string
    {
        $prefix = strtoupper($type) === 'INCOME' ? 'INC-' : 'EXP-';
        $existing = self::query()
            ->where('tenant_id', $tenantId)
            ->when($resellerId === null, fn ($q) => $q->whereNull('reseller_id'), fn ($q) => $q->where('reseller_id', $resellerId))
            ->where('code', 'like', $prefix . '%')
            ->pluck('code');

        $max = 0;
        foreach ($existing as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $code, $m)) {
                $num = (int) $m[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }
}
