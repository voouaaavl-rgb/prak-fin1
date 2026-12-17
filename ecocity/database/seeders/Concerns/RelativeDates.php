<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время

/**
 * Даты демонстрационных данных относительно момента запуска сидера (D).
 * «D+7 10:00» — дата D плюс 7 суток, время 10:00 по Asia/Almaty, хранится в UTC.
 */
trait RelativeDates
{
    /** Дата через N дней от момента запуска (отрицательное число — в прошлом). */
    protected function d(): CarbonImmutable
    {
        return DemoClock::now();
    }

    /** Дата через N дней в указанное местное время (Asia/Almaty), в UTC. */
    protected function at(int $days, string $time): CarbonImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $this->d()->setTimezone(config('ecocity.display_timezone'))
            ->addDays($days)
            ->setTime($h, $m)
            ->utc();
    }

    /** Момент N дней назад. */
    protected function daysAgo(int $days): CarbonImmutable
    {
        return $this->d()->subDays($days);
    }

    /** Момент N часов назад. */
    protected function hoursAgo(int $hours): CarbonImmutable
    {
        return $this->d()->subHours($hours);
    }
}
