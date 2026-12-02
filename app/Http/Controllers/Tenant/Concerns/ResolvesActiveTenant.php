<?php

namespace App\Http\Controllers\Tenant\Concerns;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

trait ResolvesActiveTenant
{
    /**
     * Resolve the active tenant strictly from the authenticated user without cross-tenant fallbacks.
     */
    protected function getTenant(): Tenant
    {
        $user = Auth::user();
        if (!$user || !$user->tenant_id) {
            abort(403, __('ISP Tenant membership required.'));
        }

        $tenant = $user->relationLoaded('tenant') ? $user->tenant : null;
        if (!$tenant) {
            $tenant = Tenant::find($user->tenant_id);
        }

        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        return $tenant;
    }
}
