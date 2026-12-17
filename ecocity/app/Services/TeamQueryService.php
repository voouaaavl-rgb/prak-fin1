<?php

namespace App\Services;

use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use Illuminate\Contracts\Pagination\LengthAwarePaginator; // LengthAwarePaginator — постраничный вывод с общим числом записей

/** Выборка команд для списка: поиск, фильтры, количество участников. */
class TeamQueryService
{
    public const PER_PAGE = 12;

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Team::query()
            ->with('captainMembership.user')
            ->withCount([
                'members',
                // мероприятия, на которые у команды есть подтверждённая регистрация
                'registrations as confirmed_events_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ]);

        if (empty($filters['disbanded'])) {
            $query->active();
        }

        if (! empty($filters['q'])) {
            $query->where('name', 'like', '%'.addcslashes((string) $filters['q'], '%_\\').'%');
        }

        if (! empty($filters['free'])) {
            $query->having('members_count', '<', (int) config('ecocity.max_team_size'));
        }

        match ($filters['sort'] ?? 'name') {
            '-name' => $query->orderByDesc('name'),
            'members' => $query->orderBy('members_count')->orderBy('name'),
            '-members' => $query->orderByDesc('members_count')->orderBy('name'),
            default => $query->orderBy('name'),
        };

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }
}
