<?php

namespace Database\Seeders;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Hash; // Hash — хеширование и проверка паролей (bcrypt)

/**
 * Данные для проверки производительности (не вызывается по умолчанию):
 * 2000 пользователей, 300 команд, 200 мероприятий с регистрациями.
 *
 *   php artisan db:seed --class=LoadTestSeeder
 *
 * Вставка выполняется пакетами; все ограничения БД соблюдаются
 * (одно членство, один капитан, одна действующая регистрация).
 */
class LoadTestSeeder extends Seeder
{
    private const USERS = 2000;

    private const TEAMS = 300;

    private const EVENTS = 200;

    /** Создаёт большой объём данных для проверки производительности (вставка пачками в одной транзакции). */
    public function run(): void
    {
        $now = CarbonImmutable::now('UTC')->startOfMinute();
        $password = Hash::make('loadpass1');
        $directions = Direction::pluck('id')->all();

        DB::transaction(function () use ($now, $password, $directions) {
            // пользователи
            $firstUserId = (int) DB::table('users')->max('id') + 1;
            foreach (array_chunk(range(1, self::USERS), 500) as $chunk) {
                DB::table('users')->insert(array_map(fn (int $i) => [
                    'name' => 'Нагрузочный Волонтёр '.$i,
                    'email' => sprintf('load%04d@ecocity.test', $i),
                    'phone' => sprintf('+7709%07d', $i),
                    'password' => $password,
                    'role' => 'user',
                    'is_blocked' => $i % 97 === 0,
                    'blocked_reason' => $i % 97 === 0 ? 'Нагрузочные данные' : null,
                    'blocked_at' => $i % 97 === 0 ? $now : null,
                    'created_at' => $now->subMinutes($i * 37),
                    'updated_at' => $now,
                ], $chunk));
            }
            $userIds = range($firstUserId, $firstUserId + self::USERS - 1);

            // команды: по 2–10 участников, первые 1700 пользователей в командах
            $firstTeamId = (int) DB::table('teams')->max('id') + 1;
            DB::table('teams')->insert(array_map(fn (int $i) => [
                'name' => sprintf('Нагрузка %03d', $i),
                'description' => 'Команда для проверки производительности списков и отчётов.',
                'created_at' => $now->subDays(100 - $i % 90),
                'updated_at' => $now,
            ], range(1, self::TEAMS)));

            $members = [];
            $teamSizes = [];
            $cursor = 0;
            for ($t = 0; $t < self::TEAMS; $t++) {
                $size = 2 + ($t * 7) % 9; // 2..10
                $size = min($size, 1700 - $cursor - (self::TEAMS - $t - 1) * 2);
                $teamId = $firstTeamId + $t;
                $teamSizes[$teamId] = [];
                for ($m = 0; $m < $size; $m++) {
                    $userId = $userIds[$cursor++];
                    $teamSizes[$teamId][] = $userId;
                    $members[] = [
                        'team_id' => $teamId,
                        'user_id' => $userId,
                        'is_captain' => $m === 0,
                        'joined_at' => $now->subDays(60),
                        'created_at' => $now->subDays(60),
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($members, 500) as $chunk) {
                DB::table('team_members')->insert($chunk);
            }

            // мероприятия: прошедшие завершённые и будущие с открытой регистрацией
            $firstEventId = (int) DB::table('events')->max('id') + 1;
            $events = [];
            for ($e = 0; $e < self::EVENTS; $e++) {
                $past = $e % 2 === 0;
                $start = $past ? $now->subDays(1 + $e)->setTime(10, 0) : $now->addDays(3 + $e)->setTime(10, 0);
                $events[] = [
                    'direction_id' => $directions[$e % count($directions)],
                    'title' => sprintf('Нагрузочная акция №%03d', $e + 1),
                    'description' => str_repeat('Описание мероприятия для нагрузочного тестирования. ', 3),
                    'starts_at' => $start,
                    'ends_at' => $start->addHours(3),
                    'address' => 'г. Астана, участок '.($e + 1),
                    'max_participants' => 40 + ($e % 5) * 20,
                    'registration_starts_at' => $start->subDays(30),
                    'registration_ends_at' => $start->subDay(),
                    'status' => $past ? EventStatus::Completed->value : EventStatus::Open->value,
                    'version' => 1,
                    'created_at' => $start->subDays(31),
                    'updated_at' => $now,
                ];
            }
            DB::table('events')->insert($events);

            // регистрации: у каждого мероприятия свои команды (без пересечений по времени)
            $teamIds = array_keys($teamSizes);
            $registrationId = (int) DB::table('registrations')->max('id');
            $registrations = [];
            $snapshot = [];
            foreach ($events as $index => $event) {
                $eventId = $firstEventId + $index;
                $free = $event['max_participants'];
                for ($k = 0; $k < 6; $k++) {
                    $teamId = $teamIds[($index * 6 + $k) % count($teamIds)];
                    $size = count($teamSizes[$teamId]);
                    $confirmed = $size <= $free;
                    $free -= $confirmed ? $size : 0;
                    $registrationId++;
                    $registrations[] = [
                        'id' => $registrationId,
                        'event_id' => $eventId,
                        'team_id' => $teamId,
                        'status' => $confirmed ? RegistrationStatus::Confirmed->value : RegistrationStatus::Waitlisted->value,
                        'team_size' => $size,
                        'waitlisted_at' => $confirmed ? null : $event['registration_starts_at']->addHours($k)->format('Y-m-d H:i:s.u'),
                        'confirmed_at' => $confirmed ? $event['registration_starts_at']->addHours($k) : null,
                        'created_at' => $event['registration_starts_at']->addHours($k),
                        'updated_at' => $now,
                    ];
                    if ($confirmed) {
                        foreach ($teamSizes[$teamId] as $n => $userId) {
                            $snapshot[] = [
                                'registration_id' => $registrationId,
                                'user_id' => $userId,
                                'attended' => $event['status'] === EventStatus::Completed->value ? ($userId + $n) % 5 !== 0 : null,
                                'attendance_marked_at' => $event['status'] === EventStatus::Completed->value ? $event['ends_at'] : null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }
            foreach (array_chunk($registrations, 500) as $chunk) {
                DB::table('registrations')->insert($chunk);
            }
            foreach (array_chunk($snapshot, 1000) as $chunk) {
                DB::table('registration_members')->insert($chunk);
            }
        });

        $this->command?->info('Создано: '.self::USERS.' пользователей, '.self::TEAMS.' команд, '.self::EVENTS.' мероприятий с регистрациями.');
    }
}
