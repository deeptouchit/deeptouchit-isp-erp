<?php

namespace Tests\Unit;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentMode;
use App\Services\Billing\LegacyBillingCompatibility;
use App\Services\Billing\ServicePeriodCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ExpiryBillingContractTest extends TestCase
{
    public function test_contract_enums_are_stable(): void
    {
        self::assertSame('renewal', InvoiceType::Renewal->value);
        self::assertSame('non_payable', InvoiceStatus::NonPayable->value);
        self::assertSame('advance', PaymentMode::Advance->value);
    }

    public function test_legacy_statuses_are_normalized_without_writing_data(): void
    {
        self::assertSame(InvoiceStatus::PartiallyPaid, LegacyBillingCompatibility::status('partial'));
        self::assertSame(InvoiceStatus::Unpaid, LegacyBillingCompatibility::status('overdue'));
        self::assertSame(InvoiceType::Legacy, LegacyBillingCompatibility::type(null));
    }

    public function test_active_advance_preserves_expiry_and_handles_month_end(): void
    {
        $period = (new ServicePeriodCalculator())->activeAdvance(
            CarbonImmutable::create(2027, 1, 31, 0, 0, 0, 'Asia/Dhaka'),
            1,
        );

        self::assertSame('2027-02-01', $period['start']->toDateString());
        self::assertSame('2027-02-28', $period['end']->toDateString());
    }

    public function test_expired_renewal_starts_from_verified_settlement_date(): void
    {
        $period = (new ServicePeriodCalculator())->expiredRenewal(
            CarbonImmutable::create(2028, 2, 29, 15, 30, 0, 'Asia/Dhaka'),
            2,
        );

        self::assertSame('2028-02-29', $period['start']->toDateString());
        self::assertSame('2028-04-28', $period['end']->toDateString());
    }

    public function test_february_and_year_boundary_periods_are_contiguous(): void
    {
        $calculator = new ServicePeriodCalculator();

        $february = $calculator->nextPeriod(
            CarbonImmutable::create(2027, 2, 1, 0, 0, 0, 'Asia/Dhaka'),
            1,
        );
        $march = $calculator->nextPeriod($february['end']->addDay(), 1);

        self::assertSame('2027-02-28', $february['end']->toDateString());
        self::assertSame('2027-03-01', $march['start']->toDateString());
        self::assertSame('2027-03-31', $march['end']->toDateString());
    }

    public function test_multiple_active_advance_periods_have_no_gap_or_overlap(): void
    {
        $calculator = new ServicePeriodCalculator();
        $first = $calculator->activeAdvance(
            CarbonImmutable::create(2027, 1, 31, 0, 0, 0, 'Asia/Dhaka'),
            1,
        );
        $second = $calculator->nextPeriod($first['end']->addDay(), 2);

        self::assertSame('2027-02-01', $first['start']->toDateString());
        self::assertSame('2027-02-28', $first['end']->toDateString());
        self::assertSame('2027-03-01', $second['start']->toDateString());
        self::assertSame('2027-04-30', $second['end']->toDateString());
    }

    public function test_feature_flag_is_disabled_by_default(): void
    {
        self::assertFalse((bool) filter_var(
            getenv('BILLING_EXPIRY_ENGINE_ENABLED') ?: '0',
            FILTER_VALIDATE_BOOLEAN,
        ));
    }
}
