<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;

/** UniMars protocol driver kept separate from the CoreLink identity. */
class UnimarsDriver extends CoreLinkDriver
{
    public function vendorKey(): string { return 'unimars'; }

    public function supports(TenantOlt $olt): bool
    {
        $identity = strtolower(trim($olt->vendor.' '.$olt->model));
        return str_contains($identity, 'unimars') || str_contains($identity, 'uni mars') || str_contains($identity, 'mars');
    }
}
