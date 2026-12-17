<?php

namespace Database\Seeders;

use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Models\User; // User — модель пользователя, таблица users
use Database\Seeders\Concerns\RelativeDates; // RelativeDates — даты демонстрационных данных относительно момента запуска сидера (D)
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными
use Illuminate\Support\Facades\Hash; // Hash — хеширование и проверка паролей (bcrypt)

/** Демонстрационные пользователи: 2 администратора и 30 пользователей. */
class UserSeeder extends Seeder
{
    use RelativeDates; // трейты: RelativeDates — относительные даты

    /** Реалистичные имена пользователей user01–user30 */
    private const NAMES = [
        'Айгерим Садыкова', 'Нурлан Абенов', 'Дана Касымова', 'Ерлан Жумабеков', 'Алия Нурланова',
        'Тимур Ахметов', 'Камила Исаева', 'Арман Сейткали', 'Жанна Омарова', 'Руслан Беков',
        'Асель Тулегенова', 'Данияр Мусин', 'Мадина Ержанова', 'Санжар Калиев', 'Ольга Петрова',
        'Бауыржан Утепов', 'Айдана Смагулова', 'Ильяс Рахимов', 'Гульнара Ибраева', 'Максим Ковалёв',
        'Сабина Жакупова', 'Азамат Темирханов', 'Лаура Бекмуханова', 'Олжас Нургалиев', 'Виктория Ким',
        'Ринат Шарипов', 'Әсем Төлеуова', 'Дмитрий Соколов', 'Арайлым Есенова', 'Кайрат Мамыров',
    ];

    /** Создаёт пользователей. */
    public function run(): void
    {
        $this->admin('admin@ecocity.wsk', 'adminpass', 'Администратор EcoCity', '+77010000001');
        $this->admin('admin2@ecocity.wsk', 'adminpass2', 'Второй администратор', '+77010000002');

        $password = Hash::make('userpass1');

        foreach (self::NAMES as $i => $name) {
            $n = $i + 1;
            $user = new User([
                'name' => $name,
                'email' => sprintf('user%02d@ecocity.wsk', $n),
                'phone' => sprintf('+7701%07d', 1000000 + $n * 1371),
            ]);
            $user->password = $password;
            $user->created_at = $this->daysAgo(60 - $n);
            $user->updated_at = $user->created_at;

            if ($n === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = $this->daysAgo(3);
            }

            $user->save();
        }
    }

    /** Создаёт администратора. */
    private function admin(string $email, string $password, string $name, string $phone): void
    {
        $admin = new User(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password]);
        $admin->role = UserRole::Admin;
        $admin->created_at = $this->daysAgo(90);
        $admin->save();
    }
}
