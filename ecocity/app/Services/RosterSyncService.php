<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)

/**
 * Изменение состава зарегистрированной команды (раздел 8.4).
 * Вызывается из TeamMembershipService внутри транзакции, в которой
 * команда уже заблокирована: сначала guard() для всех действующих
 * регистраций, затем изменение состава, затем sync().
 */
class RosterSyncService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private WaitlistService $waitlist,
        private AuditLogger $audit,
    ) {}

    /**
     * Проверка всех действующих регистраций команды до изменения состава.
     *
     * @return Collection<int, Registration>
     *
     * @throws BusinessRuleException
     */
    public function guard(Team $team, int $delta): Collection
    {
        $registrations = $this->activeRegistrations($team);
        $min = (int) config('ecocity.min_team_size');
        $size = $team->members()->count();

        foreach ($registrations as $registration) {
            $event = $registration->event;
            if ($registration->status !== RegistrationStatus::Confirmed || $event->status->isFinal()) {
                continue;
            }

            if ($this->isFixed($event)) {
                throw new BusinessRuleException(__('messages.roster_registration_closed', ['event' => $event->title]));
            }

            if ($delta > 0 && $event->freeSeats() < $delta) {
                throw new BusinessRuleException(__('messages.roster_no_seats', [
                    'event' => $event->title,
                    'available' => $event->freeSeats(),
                    'required' => $delta,
                ]));
            }

            if ($delta < 0 && $size + $delta < $min) {
                throw new BusinessRuleException(__('messages.roster_too_small', ['event' => $event->title, 'min' => $min]));
            }
        }

        return $registrations;
    }

    /**
     * После изменения состава: снимки подтверждённых регистраций
     * синхронизируются, размер в листе ожидания обновляется, при
     * уменьшении состава обрабатывается лист ожидания.
     *
     * @param  Collection<int, Registration>  $registrations
     */
    public function sync(Team $team, Collection $registrations, int $delta): void
    {
        $size = $team->members()->count();

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if ($registration->status === RegistrationStatus::Waitlisted) {
                $registration->team_size = $size;
                $registration->save();

                continue;
            }

            if ($event->status->isFinal() || $this->isFixed($event)) {
                continue;
            }

            $this->waitlist->syncSnapshot($registration);
            if ($delta < 0) {
                $this->waitlist->process($event);
            }
        }
    }

    /**
     * Расформирование: действующие регистрации отменяются, если это
     * допустимо; при закрытой регистрации операция блокируется.
     *
     * @throws BusinessRuleException
     */
    public function cancelForDisband(Team $team): void
    {
        $registrations = $this->activeRegistrations($team);

        foreach ($registrations as $registration) {
            $event = $registration->event;
            if ($registration->status === RegistrationStatus::Confirmed && ! $event->status->isFinal() && $this->isFixed($event)) {
                throw new BusinessRuleException(__('messages.roster_registration_closed', ['event' => $event->title]));
            }
        }

        foreach ($registrations as $registration) {
            if ($registration->event->status->isFinal()) {
                continue;
            }
            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->ended_at = now();
            $registration->end_reason = 'Команда расформирована';
            $registration->save();
            $this->audit->log('registration.cancelled', $registration, [], ['status' => 'cancelled_by_team', 'reason' => 'team_disbanded']);

            if ($wasConfirmed) {
                $this->waitlist->process($registration->event);
            }
        }
    }

    /**
     * Снимок зафиксирован: регистрация закрыта (в том числе по времени,
     * если планировщик ещё не перевёл статус).
     */
    private function isFixed(Event $event): bool
    {
        return $event->status === EventStatus::Closed
            || ($event->status === EventStatus::Open && $event->registrationPeriodOver());
    }

    /** @return Collection<int, Registration> */
    private function activeRegistrations(Team $team): Collection
    {
        $registrations = Registration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->orderBy('event_id')
            ->lockForUpdate()
            ->get();

        // мероприятия блокируются в порядке id — без взаимных блокировок
        $events = Event::whereIn('id', $registrations->pluck('event_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        return $registrations->each(fn (Registration $r) => $r->setRelation('event', $events[$r->event_id])->setRelation('team', $team));
    }
}
