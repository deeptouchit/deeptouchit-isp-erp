<?php

namespace App\Services\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;

final class LegacyBillingCompatibility
{
    public static function status(string $status): InvoiceStatus
    {
        return match ($status) {
            'partial' => InvoiceStatus::PartiallyPaid,
            'due', 'overdue' => InvoiceStatus::Unpaid,
            'paid' => InvoiceStatus::Paid,
            'cancelled' => InvoiceStatus::Cancelled,
            default => InvoiceStatus::Unpaid,
        };
    }

    public static function type(?string $type): InvoiceType
    {
        return match ($type) {
            'automatic', 'renewal', 'advance', 'manual', 'legacy' => InvoiceType::from($type),
            default => InvoiceType::Legacy,
        };
    }
}
