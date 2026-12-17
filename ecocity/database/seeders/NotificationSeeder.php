<?php

namespace Database\Seeders;

use App\Models\User; // User — модель пользователя, таблица users
use App\Notifications\SystemNotification; // SystemNotification — внутреннее уведомление платформы (канал database)
use Database\Seeders\Concerns\RelativeDates; // RelativeDates — даты демонстрационных данных относительно момента запуска сидера (D)
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)

/** Демонстрационные уведомления. */
class NotificationSeeder extends Seeder
{
    use RelativeDates; // трейты: RelativeDates — относительные даты

    /** Создаёт уведомления пользователям. */
    public function run(): void
    {
        $user01 = User::where('email', 'user01@ecocity.wsk')->firstOrFail();

        // у user01: 2 непрочитанных и 1 прочитанное уведомление
        $rows = [
            ['join_request.created', 'Новая заявка на вступление в команду «Зелёный патруль» от пользователя Ринат Шарипов.', '/teams/1', 2, null],
            ['registration.waitlisted', 'Команда «Зелёный патруль» поставлена в лист ожидания мероприятия «Чистые улицы Старого города».', '/events/3', 1, null],
            ['registration.confirmed', 'Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.', '/events/1', 5, 4],
        ];

        foreach ($rows as [$event, $text, $url, $createdDaysAgo, $readDaysAgo]) {
            $user01->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => SystemNotification::class,
                'data' => ['event' => $event, 'text' => $text, 'url' => $url],
                'read_at' => $readDaysAgo ? $this->daysAgo($readDaysAgo) : null,
                'created_at' => $this->daysAgo($createdDaysAgo),
                'updated_at' => $this->daysAgo($createdDaysAgo),
            ]);
        }
    }
}
