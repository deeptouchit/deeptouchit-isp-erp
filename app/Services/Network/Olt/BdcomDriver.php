<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;

/** BDCOM's verified FastCGI protocol implementation. */
class BdcomDriver extends FastCgiDriver
{
    public function vendorKey(): string { return 'bdcom'; }

    public function supports(TenantOlt $olt): bool
    {
        $identity = strtolower(trim($olt->vendor.' '.$olt->model));
        return str_contains($identity, 'bdcom') || str_contains($identity, 'dn08ep') || str_contains($identity, 'dn-10g');
    }
}
