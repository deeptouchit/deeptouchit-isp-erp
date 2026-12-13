<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'owner_capabilities')) {
            return;
        }

        // An owner with no assigned capability set is the legacy full-access owner.
        // Restore that explicit state for accounts accidentally saved with an empty set.
        DB::table('users')
            ->whereIn('role', ['owner', 'super_admin'])
            ->where(function ($query): void {
                $query->whereNull('owner_capabilities')
                    ->orWhere('owner_capabilities', '[]');
            })
            ->update(['owner_capabilities' => null]);
    }

    public function down(): void
    {
        // Do not recreate a restricted capability set automatically.
    }
};
