<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;

interface OltDriverContract
{
    public function vendorKey(): string;

    public function supports(TenantOlt $olt): bool;

    public function syncOnus(TenantOlt $olt): array;

    public function normalizeOnu(array $raw, array $defaults = []): array;

    /** @return array<string, bool|array<int, string>> */
    public function capabilities(): array;

    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array;
}
