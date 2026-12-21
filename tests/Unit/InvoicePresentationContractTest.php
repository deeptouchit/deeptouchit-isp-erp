<?php

namespace Tests\Unit;

use App\Models\TenantCustomerInvoice;
use Tests\TestCase;

class InvoicePresentationContractTest extends TestCase
{
    public function test_non_payable_invoice_has_non_payable_badge(): void
    {
        $invoice = new TenantCustomerInvoice();
        $invoice->setRawAttributes(['status' => 'non_payable']);

        self::assertSame('Non-payable', $invoice->status_badge['label']);
    }

    public function test_paid_advance_invoice_has_advance_paid_badge(): void
    {
        $invoice = new TenantCustomerInvoice();
        $invoice->setRawAttributes(['status' => 'paid', 'invoice_type' => 'advance']);

        self::assertSame('Advance Paid', $invoice->status_badge['label']);
    }
}
