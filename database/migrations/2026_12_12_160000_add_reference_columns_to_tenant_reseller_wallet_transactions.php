<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_reseller_wallet_transactions')) {
            return;
        }

        Schema::table('tenant_reseller_wallet_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_id')) {
                $table->unsignedBigInteger('reference_id')->nullable()->after('reference_no');
                $table->index('reference_id', 'trwt_ref_id_idx');
            }
            if (!Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_type')) {
                $table->string('reference_type', 60)->nullable()->after('reference_id');
                $table->index('reference_type', 'trwt_ref_type_idx');
            }
        });

        // Backfill reference_type for existing records based on historical descriptions
        DB::table('tenant_reseller_wallet_transactions')
            ->whereNull('reference_type')
            ->where('type', 'CREDIT')
            ->where(function ($q) {
                $q->whereRaw("LOWER(COALESCE(description, '')) LIKE ?", ['%recharge%'])
                  ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", ['%top-up%'])
                  ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", ['%deposit%']);
            })
            ->update(['reference_type' => 'recharge']);

        DB::table('tenant_reseller_wallet_transactions')
            ->whereNull('reference_type')
            ->where('type', 'CREDIT')
            ->where(function ($q) {
                $q->whereRaw("LOWER(COALESCE(description, '')) LIKE ?", ['%commission%'])
                  ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", ['%share%']);
            })
            ->update(['reference_type' => 'commission']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('tenant_reseller_wallet_transactions')) {
            return;
        }

        Schema::table('tenant_reseller_wallet_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_type')) {
                $table->dropIndex('trwt_ref_type_idx');
                $table->dropColumn('reference_type');
            }
            if (Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_id')) {
                $table->dropIndex('trwt_ref_id_idx');
                $table->dropColumn('reference_id');
            }
        });
    }
};
