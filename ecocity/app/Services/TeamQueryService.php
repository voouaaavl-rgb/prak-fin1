<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
