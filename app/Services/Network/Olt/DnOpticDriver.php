<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;

/** DN08EP/DN Optic EPON OLT driver; this is not a BDCOM identity. */
class DnOpticDriver extends FastCgiDriver
{
    public function vendorKey(): string { return 'dn_optic'; }
    public function supports(TenantOlt $olt): bool
    {
        $identity = strtolower(trim($olt->vendor.' '.$olt->model));
        return str_contains($identity, 'dn08ep') || str_contains($identity, 'dn-10g') || str_contains($identity, 'dn optic');
    }
}
