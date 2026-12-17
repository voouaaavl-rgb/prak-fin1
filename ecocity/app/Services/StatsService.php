<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\RegistrationMember; // RegistrationMember — модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Support\Facades\Cache; // Cache — кэш (хранится в базе данных)

/**
 * Блок «EcoCity в цифрах»: один сервис для главной и «О компании».
 * Результат кэшируется на stats_cache_minutes минут.
 */
class StatsService
{
    public const CACHE_KEY = 'ecocity.stats';

    /** @return array{users: int, teams: int, events: int, volunteers: int} */
    public function get(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes((int) config('ecocity.stats_cache_minutes')),
            fn () => $this->calculate(),
        );
    }

    /** Принудительный сброс: смена статуса мероприятия, отметки присутствия */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array{users: int, teams: int, events: int, volunteers: int} */
    private function calculate(): array
    {
        return [
            'users' => User::where('role', UserRole::User->value)->where('is_blocked', false)->count(),
            'teams' => Team::active()->count(),
            'events' => Event::where('status', EventStatus::Completed->value)->count(),
            'volunteers' => RegistrationMember::query()
                ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
                ->join('events', 'events.id', '=', 'registrations.event_id')
                ->where('events.status', EventStatus::Completed->value)
                ->where('registrations.status', RegistrationStatus::Confirmed->value)
                ->where('registration_members.attended', true)
                ->count(),
        ];
    }
}
