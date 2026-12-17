<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время

/**
 * Момент D — общий для всех сидеров одного запуска.
 */
final class DemoClock
{
    private static ?CarbonImmutable $moment = null;

    /** Запоминает момент запуска сидеров — все даты считаются от него. */
    public static function start(): void
    {
        self::$moment = CarbonImmutable::now('UTC');
    }

    /** Зафиксированное «сейчас» для сидеров. */
    public static function now(): CarbonImmutable
    {
        return self::$moment ??= CarbonImmutable::now('UTC');
    }
}
