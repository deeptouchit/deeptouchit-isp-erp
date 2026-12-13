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

        DB::table('users')->whereIn('role', ['owner', 'super_admin'])
            ->select(['id', 'owner_capabilities'])
            ->orderBy('id')
            ->get()
            ->each(function (object $user): void {
                $capabilities = $user->owner_capabilities;
                $decoded = is_string($capabilities) ? json_decode($capabilities, true) : $capabilities;

                if (is_array($decoded) && $decoded === []) {
                    DB::table('users')->where('id', $user->id)->update(['owner_capabilities' => null]);
                }
            });
    }

    public function down(): void
    {
        // Do not recreate an empty capability set automatically.
    }
};
