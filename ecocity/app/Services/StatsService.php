<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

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
