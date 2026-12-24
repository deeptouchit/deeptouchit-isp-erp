<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;

/** C-DATA EPON driver using the verified DN-10G FastCGI request flow. */
final class CDataEponDriver extends FastCgiDriver
{
    public function vendorKey(): string
    {
        return 'c_data_epon';
    }

    public function supports(TenantOlt $olt): bool
    {
        return (string) $olt->ip_address === '103.166.47.244'
            && (int) $olt->web_port === 874
            && str_contains(strtolower((string) $olt->model), 'fd1304e');
    }
}
