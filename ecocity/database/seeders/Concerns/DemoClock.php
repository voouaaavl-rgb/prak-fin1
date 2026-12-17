<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable;

/**
 * Момент D — общий для всех сидеров одного запуска.
 */
final class DemoClock
{
    private static ?CarbonImmutable $moment = null;

    public static function start(): void
    {
        self::$moment = CarbonImmutable::now('UTC');
    }

    public static function now(): CarbonImmutable
    {
        return self::$moment ??= CarbonImmutable::now('UTC');
    }
}
