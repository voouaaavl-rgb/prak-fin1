<?php

namespace App\Services;

use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\RegistrationMember; // RegistrationMember — модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)

/**
 * Лист ожидания и снимок состава регистраций (разделы 8.3, 8.5).
 * Методы вызываются внутри транзакции, в которой мероприятие уже
 * заблокировано (SELECT … FOR UPDATE).
 */
class WaitlistService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    /**
     * Обработка листа ожидания (FIFO): каждая команда, весь состав которой
     * помещается в свободные места и для которой выполняются остальные
     * правила, подтверждается; неподходящие сохраняют позицию.
     *
     * @return int количество подтверждённых регистраций
     */
    public function process(Event $event): int
    {
        if (! $event->isRegistrationOpenNow()) {
            return 0;
        }

        $free = $event->max_participants - $event->occupiedSeats();
        if ($free <= 0) {
            return 0;
        }

        $min = (int) config('ecocity.min_team_size');
        $confirmed = 0;

        $queue = Registration::with('team')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($queue as $registration) {
            $size = $registration->team->members()->count();
            if ($size < $min || $size > $free || $this->overlappingRegistration($event, $registration->team, $registration->id) !== null) {
                continue;
            }

            $this->confirm($registration, $size);
            $free -= $size;
            $confirmed++;

            $this->notifier->send($registration->team->members()->with('user')->get()->pluck('user'), 'registration.confirmed',
                'Регистрация команды «'.$registration->team->name.'» на мероприятие «'.$event->title.'» подтверждена из листа ожидания.',
                route('events.show', $event, absolute: false));
            $this->audit->log('registration.confirmed_from_waitlist', $registration, ['status' => 'waitlisted'], ['status' => 'confirmed', 'team_size' => $size], null, true);

            if ($free <= 0) {
                break;
            }
        }

        return $confirmed;
    }

    /** Подтверждение регистрации со снимком текущего состава команды */
    public function confirm(Registration $registration, int $size): void
    {
        $registration->status = RegistrationStatus::Confirmed;
        $registration->team_size = $size;
        $registration->confirmed_at = now();
        $registration->save();

        $this->syncSnapshot($registration);
    }

    /** Синхронизация снимка с текущим составом команды */
    public function syncSnapshot(Registration $registration): void
    {
        $current = $registration->team->members()->pluck('user_id');
        $snapshot = $registration->members()->pluck('user_id');

        $registration->members()->whereIn('user_id', $snapshot->diff($current))->delete();
        foreach ($current->diff($snapshot) as $userId) {
            RegistrationMember::create(['registration_id' => $registration->id, 'user_id' => $userId]);
        }

        $registration->team_size = $current->count();
        $registration->save();
    }

    /**
     * Действующая регистрация команды на мероприятие, пересекающееся по времени.
     */
    public function overlappingRegistration(Event $event, Team $team, ?int $exceptRegistrationId = null): ?Registration
    {
        return Registration::with('event')
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->where('event_id', '!=', $event->id)
            ->when($exceptRegistrationId, fn ($q) => $q->where('id', '!=', $exceptRegistrationId))
            ->whereHas('event', fn ($q) => $q
                ->where('starts_at', '<', $event->ends_at)
                ->where('ends_at', '>', $event->starts_at))
            ->first();
    }

    /**
     * Закрытие регистрации: лист ожидания истекает, капитаны получают уведомление.
     */
    public function expire(Event $event): int
    {
        $waiting = Registration::with('team.captainMembership.user')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->lockForUpdate()
            ->get();

        foreach ($waiting as $registration) {
            $registration->status = RegistrationStatus::WaitlistExpired;
            $registration->ended_at = now();
            $registration->save();

            $this->notifier->send($registration->team->captainMembership?->user, 'registration.waitlist_expired',
                'Регистрация на мероприятие «'.$event->title.'» закрыта. Команда «'.$registration->team->name.'» не была подтверждена: лист ожидания истёк.',
                route('events.show', $event, absolute: false));
        }

        return $waiting->count();
    }

    /** Позиции команд в листе ожидания: [registration_id => позиция] */
    public static function positions(Collection $waitlist): array
    {
        return $waitlist->values()->mapWithKeys(fn ($r, $i) => [$r->id => $i + 1])->all();
    }
}
