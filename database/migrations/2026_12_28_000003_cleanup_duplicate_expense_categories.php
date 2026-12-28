<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_expense_categories') || ! Schema::hasTable('tenant_expense_transactions')) {
            return;
        }

        // Bloated old seeded category names that can be safely removed ONLY when tx_count === 0.
        $legacyBloatedNames = [
            'Upstream Bandwidth & IIG/NTTN',
            'Fiber Cable, Splicing & Pole Rent',
            'Office, POP & Tower Rent',
            'Electricity & Generator Power',
            'Staff Salary & Field Allowances',
            'Hardware, OLT, Switch & ONU Assets',
            'Cloud SaaS, Radius & SMS Credits',
            'Office Entertainment & Stationary',
            'BTRC Licensing, Govt Tax & VAT',
            'Marketing, Leaflets & Promotion',
            'Vehicle Fuel & Emergency Conveyance',
            'General Miscellaneous Expense',
            'New Connection & Installation Fees',
            'ONU & WiFi Router Device Sales',
            'Optical Fiber Line Laying Surcharge',
            'Hardware Repair & Service Charges',
            'Other Miscellaneous Income',
        ];

        $usedCategoryIds = DB::table('tenant_expense_transactions')
            ->distinct()
            ->pluck('category_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        // 1. Delete unused legacy bloated categories (never touches any category with transactions).
        $deleteQuery = DB::table('tenant_expense_categories')
            ->whereIn('name', $legacyBloatedNames);

        if (! empty($usedCategoryIds)) {
            $deleteQuery->whereNotIn('id', $usedCategoryIds);
        }

        $deleteQuery->delete();

        // 2. Also remove exact duplicate unused categories per (tenant_id, reseller_id, type, lower(name)), keeping lowest ID.
        $all = DB::table('tenant_expense_categories')
            ->orderBy('id')
            ->get(['id', 'tenant_id', 'reseller_id', 'type', 'name']);

        $seen = [];
        $dupIdsToDelete = [];
        $usedLookup = array_flip($usedCategoryIds);

        foreach ($all as $cat) {
            $key = $cat->tenant_id . '|' . ($cat->reseller_id ?? 'null') . '|' . strtoupper((string) $cat->type) . '|' . mb_strtolower(trim((string) $cat->name));
            if (isset($seen[$key])) {
                if (! isset($usedLookup[(int) $cat->id])) {
                    $dupIdsToDelete[] = (int) $cat->id;
                }
            } else {
                $seen[$key] = (int) $cat->id;
            }
        }

        if (! empty($dupIdsToDelete)) {
            DB::table('tenant_expense_categories')->whereIn('id', $dupIdsToDelete)->delete();
        }

        // 3. Ensure each tenant has the clean simple direct income heads & Electricity head without duplicating.
        $hasResellerCol = Schema::hasColumn('tenant_expense_categories', 'reseller_id');
        $hasCodeCol = Schema::hasColumn('tenant_expense_categories', 'code');
        $tenantIds = DB::table('tenants')->pluck('id');

        $simpleHeads = [
            ['name' => 'Electricity & Generator', 'type' => 'EXPENSE', 'code' => 'EXP-05'],
            ['name' => 'New Connection Fee', 'type' => 'INCOME', 'code' => 'INC-01'],
            ['name' => 'Router / ONU Sales', 'type' => 'INCOME', 'code' => 'INC-02'],
            ['name' => 'Other Income', 'type' => 'INCOME', 'code' => 'INC-03'],
        ];

        foreach ($tenantIds as $tenantId) {
            foreach ($simpleHeads as $head) {
                $exists = DB::table('tenant_expense_categories')
                    ->where('tenant_id', $tenantId)
                    ->whereRaw('UPPER(type) = ?', [$head['type']])
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($head['name'])])
                    ->when($hasResellerCol, fn ($q) => $q->whereNull('reseller_id'))
                    ->exists();

                if ($exists) {
                    continue;
                }

                $row = [
                    'tenant_id' => $tenantId,
                    'name' => $head['name'],
                    'type' => $head['type'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($hasResellerCol) {
                    $row['reseller_id'] = null;
                }
                if ($hasCodeCol) {
                    $row['code'] = $head['code'];
                }

                DB::table('tenant_expense_categories')->insert($row);
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
