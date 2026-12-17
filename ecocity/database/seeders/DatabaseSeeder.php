<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\DemoClock; // DemoClock — момент D — общий для всех сидеров одного запуска
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными

/**
 * Демонстрационные данные строго по Приложению А.
 * Даты задаются относительно момента запуска (D).
 */
class DatabaseSeeder extends Seeder
{
    /** Запускает все сидеры демонстрационных данных по порядку. */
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
