<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Exceptions\NotEnoughSeatsException; // NotEnoughSeatsException — мест не хватает — капитану предлагается встать в лист ожидания
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/**
 * Регистрация команд на мероприятия (разделы 8.1–8.3).
 * Проверка мест и подтверждение — атомарно: команда и мероприятие
 * блокируются SELECT … FOR UPDATE (всегда в порядке «команда → мероприятие»).
 */
class EventRegistrationService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private WaitlistService $waitlist,
        private Notifier $notifier,
        private AuditLogger $audit,
        private StatsService $stats,
    ) {}

    /**
     * Регистрация команды: подтверждается, если мест хватает на весь состав.
     *
     * @throws NotEnoughSeatsException мест недостаточно (можно встать в лист ожидания)
     * @throws BusinessRuleException
     */
    public function register(Event $event, User $captain): Registration
    {
        $registration = DB::transaction(function () use ($event, $captain) {
            [$team, $event, $size] = $this->lockAndCheck($event, $captain);

            $free = $event->freeSeats();
            if ($size > $free) {
                throw new NotEnoughSeatsException(__('messages.not_enough_seats', ['required' => $size, 'available' => $free]), 'warning');
            }

            $registration = $this->newRegistration($event, $team, $captain, $size);
            $this->waitlist->confirm($registration, $size);

            $this->notifier->send($team->members()->with('user')->get()->pluck('user'), 'registration.confirmed',
                'Команда «'.$team->name.'» зарегистрирована на мероприятие «'.$event->title.'» ('.Fmt::dt($event->starts_at).').',
                route('events.show', $event, absolute: false));
            $this->audit->log('registration.created', $registration, [], ['status' => 'confirmed', 'event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size], $captain);

            return $registration;
        });

        $this->stats->flush();

        return $registration;
    }

    /**
     * Постановка в лист ожидания (отдельное действие капитана).
     *
     * @throws BusinessRuleException
     */
    public function joinWaitlist(Event $event, User $captain): Registration
    {
        return DB::transaction(function () use ($event, $captain) {
            [$team, $event, $size] = $this->lockAndCheck($event, $captain);

            if ($size <= $event->freeSeats()) {
                throw new BusinessRuleException('Свободных мест достаточно — зарегистрируйте команду без листа ожидания.', 'info');
            }

            $registration = $this->newRegistration($event, $team, $captain, $size);
            $registration->status = RegistrationStatus::Waitlisted;
            $registration->waitlisted_at = now();
            $registration->save();

            $this->audit->log('registration.waitlisted', $registration, [], ['status' => 'waitlisted', 'event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size], $captain);

            return $registration;
        });
    }

    /**
     * Отмена регистрации капитаном (или выход из листа ожидания) — только
     * пока регистрация на мероприятие открыта.
     *
     * @throws BusinessRuleException
     */
    public function cancel(Registration $registration, User $captain): void
    {
        DB::transaction(function () use ($registration, $captain) {
            Team::whereKey($registration->team_id)->lockForUpdate()->first();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $registration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $registration->isActive()) {
                throw new BusinessRuleException('Регистрация уже не действует.');
            }
            if (! $event->isRegistrationOpenNow()) {
                throw new BusinessRuleException(__('messages.registration_closed', ['event' => $event->title]));
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $this->end($registration, RegistrationStatus::CancelledByTeam, null);
            $this->audit->log('registration.cancelled', $registration, ['status' => $wasConfirmed ? 'confirmed' : 'waitlisted'], ['status' => 'cancelled_by_team'], $captain);

            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }
        });

        $this->stats->flush();
    }

    /**
     * Исключение команды администратором (с причиной) — в том числе при
     * закрытой регистрации; не для завершённых и отменённых мероприятий.
     *
     * @throws BusinessRuleException
     */
    public function exclude(Registration $registration, User $admin, string $reason): void
    {
        DB::transaction(function () use ($registration, $admin, $reason) {
            Team::whereKey($registration->team_id)->lockForUpdate()->first();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $registration = Registration::with('team')->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $registration->isActive()) {
                throw new BusinessRuleException('Регистрация уже не действует.');
            }
            if ($event->status->isFinal()) {
                throw new BusinessRuleException('Регистрации мероприятия в статусе «'.$event->status->label().'» изменить нельзя.');
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $recipients = $wasConfirmed
                ? $registration->members()->with('user')->get()->pluck('user')
                : $registration->team->members()->with('user')->get()->pluck('user');

            $this->end($registration, RegistrationStatus::ExcludedByAdmin, $reason);

            $this->notifier->send($recipients, 'registration.excluded',
                'Команда «'.$registration->team->name.'» исключена из мероприятия «'.$event->title.'». Причина: '.$reason,
                route('events.show', $event, absolute: false));
            $this->audit->log('registration.excluded', $registration, ['status' => $wasConfirmed ? 'confirmed' : 'waitlisted'], ['status' => 'excluded_by_admin', 'reason' => $reason], $admin);

            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }
        });

        $this->stats->flush();
    }

    /**
     * Общие проверки в порядке: статус и период, повторная регистрация,
     * размер команды, пересечение по времени.
     *
     * @return array{0: Team, 1: Event, 2: int}
     */
    private function lockAndCheck(Event $event, User $captain): array
    {
        $membership = $captain->membership()->first();
        if ($membership === null || ! $membership->is_captain) {
            throw new BusinessRuleException('Регистрировать команду может только её капитан.');
        }

        $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
        $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

        if ($event->status !== EventStatus::Open || $event->registrationPeriodOver()) {
            throw new BusinessRuleException(__('messages.registration_closed', ['event' => $event->title]));
        }
        if ($event->registrationNotStarted()) {
            throw new BusinessRuleException(__('messages.registration_not_started', [
                'event' => $event->title,
                'datetime' => Fmt::dt($event->registration_starts_at),
            ]));
        }

        $duplicate = Registration::where('event_id', $event->id)->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())->exists();
        if ($duplicate) {
            throw new BusinessRuleException(__('messages.already_registered', ['team' => $team->name]));
        }

        $size = $team->members()->count();
        $min = (int) config('ecocity.min_team_size');
        if ($size < $min) {
            throw new BusinessRuleException(__('messages.team_too_small', ['min' => $min]));
        }

        if ($overlap = $this->waitlist->overlappingRegistration($event, $team)) {
            throw new BusinessRuleException(__('messages.time_overlap', ['team' => $team->name, 'event' => $overlap->event->title]));
        }

        return [$team, $event, $size];
    }

    /** Создаёт объект регистрации (ещё не сохранённый). */
    private function newRegistration(Event $event, Team $team, User $captain, int $size): Registration
    {
        $registration = new Registration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'team_size' => $size,
            'created_by' => $captain->id,
        ]);
        $registration->setRelation('team', $team);

        return $registration;
    }

    /** Завершает регистрацию с указанным статусом и причиной. */
    private function end(Registration $registration, RegistrationStatus $status, ?string $reason): void
    {
        $registration->status = $status;
        $registration->ended_at = now();
        $registration->end_reason = $reason;
        $registration->save();
    }
}
