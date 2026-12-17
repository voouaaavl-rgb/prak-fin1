<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\DemoClock;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные данные строго по Приложению А.
 * Даты задаются относительно момента запуска (D).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // момент D фиксируется при каждом запуске (и в каждом тесте)
        DemoClock::start();

        $this->call([
            DirectionSeeder::class,
            UserSeeder::class,
            TeamSeeder::class,
            EventSeeder::class,
            VolunteerApplicationSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
