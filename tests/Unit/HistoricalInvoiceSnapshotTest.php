<?php

namespace Tests\Unit;

use App\Models\TenantCustomerInvoice;
use Tests\TestCase;

class HistoricalInvoiceSnapshotTest extends TestCase
{
    public function test_invoice_package_display_uses_snapshot_without_live_package_fallback(): void
    {
        $invoice = new TenantCustomerInvoice();
        $invoice->setRawAttributes(['package_name' => 'START - 15 Mbps']);

        $invoice->setRelation('package', (object) [
            'name' => 'Renamed Live Package',
            'package_name' => 'Renamed Live Package',
        ]);

        self::assertSame('START - 15 Mbps', $invoice->mikrotik_package_name);
    }

    public function test_invoice_without_snapshot_is_not_guessed_from_current_package(): void
    {
        $invoice = new TenantCustomerInvoice();
        $invoice->setRawAttributes([]);
        $invoice->setRelation('package', (object) ['name' => 'Current Package']);

        self::assertSame('Historical package unavailable', $invoice->mikrotik_package_name);
    }
}
