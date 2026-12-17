<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\RegistrationMember; // RegistrationMember — модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия
use App\Models\User; // User — модель пользователя, таблица users
use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications
use App\Support\Phone; // Phone — нормализация телефонов Казахстана/России к виду +7XXXXXXXXXX
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/** Изменение профиля пользователя. */
class ProfileService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(private AuditLogger $audit) {}

    /**
     * «Мои мероприятия»: предстоящие (лично в составе подтверждённой регистрации)
     * и история участия на завершённых мероприятиях с отметкой присутствия.
     *
     * @return array{upcoming: Collection, history: Collection}
     */
    public function myEvents(User $user): array
    {
        $base = RegistrationMember::query()
            ->select('registration_members.*')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('registration_members.user_id', $user->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->with(['registration.event.direction', 'registration.team']);

        $upcoming = (clone $base)
            ->whereIn('events.status', [EventStatus::Open->value, EventStatus::Closed->value])
            ->where('events.ends_at', '>', now())
            ->orderBy('events.starts_at')
            ->get();

        $history = (clone $base)
            ->where('events.status', EventStatus::Completed->value)
            ->orderByDesc('events.starts_at')
            ->get();

        return ['upcoming' => $upcoming, 'history' => $history];
    }

    /** Анкета волонтёра, из которой был создан пользователь (для показа в профиле). */
    public function volunteerPreferences(User $user): ?VolunteerApplication
    {
        return VolunteerApplication::with('direction')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();
    }

    /** @param array{name: string, email: string, phone: string} $data */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => Phone::normalize($data['phone']),
            ]);
            [$old, $new] = $this->audit->diff($user);
            if ($new !== []) {
                $user->save();
                $this->audit->log('user.profile_updated', $user, $old, $new);
            }
        });
    }
}
