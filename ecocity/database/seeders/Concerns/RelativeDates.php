<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable;

/**
 * Даты демонстрационных данных относительно момента запуска сидера (D).
 * «D+7 10:00» — дата D плюс 7 суток, время 10:00 по Asia/Almaty, хранится в UTC.
 */
trait RelativeDates
{
    protected static ?CarbonImmutable $d = null;

    protected function d(): CarbonImmutable
    {
        return static::$d ??= CarbonImmutable::now('UTC');
    }

    protected function at(int $days, string $time): CarbonImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $this->d()->setTimezone(config('ecocity.display_timezone'))
            ->addDays($days)
            ->setTime($h, $m)
            ->utc();
    }

    protected function daysAgo(int $days): CarbonImmutable
    {
        return $this->d()->subDays($days);
    }

    protected function hoursAgo(int $hours): CarbonImmutable
    {
        return $this->d()->subHours($hours);
    }
}
