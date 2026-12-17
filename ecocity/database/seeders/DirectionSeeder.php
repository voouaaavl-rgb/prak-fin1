<?php

namespace Database\Seeders;

use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными

/** Справочник направлений деятельности. */
class DirectionSeeder extends Seeder
{
    /** Создаёт направления. */
    public function run(): void
    {
        $directions = [
            ['name' => 'Уборка парков и скверов', 'slug' => 'parks', 'placeholder' => 'park.jpg', 'icon' => 'tree',
                'description' => 'Очищаем зелёные зоны от мусора, листвы и сухих веток.'],
            ['name' => 'Очистка берегов водоёмов', 'slug' => 'rivers', 'placeholder' => 'river.jpg', 'icon' => 'water',
                'description' => 'Собираем пластик и бытовые отходы на берегах рек и озёр.'],
            ['name' => 'Уборка городских улиц', 'slug' => 'streets', 'placeholder' => 'street.jpg', 'icon' => 'broom',
                'description' => 'Наводим порядок во дворах, на улицах и в общественных пространствах.'],
            ['name' => 'Озеленение территорий', 'slug' => 'greening', 'placeholder' => 'greening.jpg', 'icon' => 'sprout',
                'description' => 'Сажаем деревья, кустарники и цветы, ухаживаем за посадками.'],
        ];

        foreach ($directions as $i => $data) {
            Direction::create($data + ['sort' => $i + 1]);
        }
    }
}
