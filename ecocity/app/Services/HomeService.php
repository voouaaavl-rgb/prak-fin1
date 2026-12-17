<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class HomeService
{
    /**
     * Персональный призыв к действию в главном баннере.
     *
     * @return array{label: string, url: string}
     */
    public function callToAction(?User $user): array
    {
        if ($user === null) {
            return ['label' => 'Стать волонтёром', 'url' => Route::has('volunteer') ? route('volunteer') : route('register')];
        }

        $teamId = $user->isAdmin() ? null : $user->membership?->team_id;

        if ($teamId === null) {
            if ($user->isAdmin() || ! Route::has('teams.index')) {
                return ['label' => 'Все мероприятия', 'url' => route('events.index')];
            }

            return ['label' => 'Найти команду', 'url' => route('teams.index')];
        }

        // ближайшее мероприятие команды пользователя
        $nearest = Registration::query()
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('registrations.team_id', $teamId)
            ->whereIn('registrations.status', RegistrationStatus::activeValues())
            ->whereIn('events.status', [EventStatus::Open->value, EventStatus::Closed->value])
            ->where('events.starts_at', '>', now())
            ->orderBy('events.starts_at')
            ->select('events.id', 'events.title')
            ->first();

        if ($nearest !== null) {
            return ['label' => 'Ближайшее мероприятие команды: «'.$nearest->title.'»', 'url' => route('events.show', $nearest->id)];
        }

        return ['label' => 'Выбрать мероприятие', 'url' => route('events.index')];
    }
}
