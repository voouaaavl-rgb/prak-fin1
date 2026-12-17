<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Демонстрационные данные строго по Приложению А.
 * Даты задаются относительно момента запуска (D).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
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
