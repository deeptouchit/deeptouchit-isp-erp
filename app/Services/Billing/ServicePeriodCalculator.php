<?php

namespace App\Services\Billing;

use Carbon\CarbonImmutable;

final class ServicePeriodCalculator
{
    public function nextPeriod(CarbonImmutable $start, int $months = 1): array
    {
        $months = max(1, $months);
        $end = $start->addMonthsNoOverflow($months)->subDay();

        return ['start' => $start, 'end' => $end];
    }

    public function activeAdvance(CarbonImmutable $currentExpiry, int $months = 1): array
    {
        return $this->nextPeriod($currentExpiry->addDay(), $months);
    }

    public function expiredRenewal(CarbonImmutable $settledAt, int $months = 1): array
    {
        return $this->nextPeriod($settledAt->startOfDay(), $months);
    }
}
