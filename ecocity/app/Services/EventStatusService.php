<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Mail\EventCancelledMail; // EventCancelledMail — письмо об отмене мероприятия — отправляется через очередь (database)
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\EventStatusHistory; // EventStatusHistory — модель записи истории статусов мероприятия, таблица event_status_histories
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Mail; // Mail — отправка писем

/**
 * Жизненный цикл мероприятия (раздел 7.5). Любой переход проверяется на
 * сервере; $actor = null — автоматический переход («Система»).
 */
class EventStatusService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private WaitlistService $waitlist,
        private Notifier $notifier,
        private AuditLogger $audit,
        private StatsService $stats,
    ) {}

    /** Статусы, доступные из текущего с учётом условий (для формы) */
    public function availableTransitions(Event $event): array
    {
        return array_values(array_filter(
            $event->status->allowedTransitions(),
            fn (EventStatus $to) => $this->conditionError($event, $to) === null,
        ));
    }

    /**
     * @throws BusinessRuleException
     */
    public function transition(Event $event, EventStatus $to, ?User $actor, ?string $comment = null): Event
    {
        $event = DB::transaction(function () use ($event, $to, $actor, $comment) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $event->status;

            if (! $from->canTransitionTo($to)) {
                throw new BusinessRuleException(__('messages.status_transition_invalid', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ]));
            }
            if ($error = $this->conditionError($event, $to, $comment, checkComment: true)) {
                throw new BusinessRuleException($error);
            }

            $event->status = $to;
            if ($to === EventStatus::Cancelled) {
                $event->cancel_reason = $comment;
            }
            $event->version = $event->version + 1;
            $event->save();

            EventStatusHistory::create([
                'event_id' => $event->id,
                'user_id' => $actor?->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'comment' => $comment,
            ]);

            $this->audit->log('event.status_changed', $event, ['status' => $from->value], ['status' => $to->value, 'comment' => $comment], $actor, $actor === null);

            match ($to) {
                EventStatus::Closed => $this->waitlist->expire($event),
                EventStatus::Cancelled => $this->cancelRegistrations($event, (string) $comment),
                // повторное открытие: освободившиеся места заполняются из листа ожидания
                EventStatus::Open => $this->waitlist->process($event),
                default => null,
            };

            return $event;
        });

        $this->stats->flush();

        return $event;
    }

    /** Текст ошибки, если условие перехода не выполнено */
    private function conditionError(Event $event, EventStatus $to, ?string $comment = null, bool $checkComment = false): ?string
    {
        $from = $event->status;

        return match (true) {
            $from === EventStatus::Draft && $to === EventStatus::Open && ! $event->registration_ends_at->isFuture() => 'Чтобы открыть регистрацию, окончание регистрации должно быть в будущем.',
            $from === EventStatus::Open && $to === EventStatus::Draft && $event->registrations()->exists() => 'Вернуть мероприятие в черновик нельзя: у него уже есть регистрации.',
            $from === EventStatus::Closed && $to === EventStatus::Open && $event->starts_at->isPast() => 'Мероприятие уже началось, открыть регистрацию повторно нельзя.',
            $from === EventStatus::Closed && $to === EventStatus::Open && ! $event->registration_ends_at->isFuture() => 'Чтобы открыть регистрацию повторно, сначала продлите окончание регистрации.',
            $to === EventStatus::Completed && ! $event->hasEnded() => 'Перевести мероприятие в статус «Завершено» можно только после его окончания ('.Fmt::dt($event->ends_at).').',
            $to === EventStatus::Cancelled && $checkComment && mb_strlen(trim((string) $comment)) < 10 => 'Укажите причину отмены (не менее 10 символов).',
            default => null,
        };
    }

    /**
     * Отмена: все действующие регистрации прекращаются, участники получают
     * уведомление и письмо (через очередь).
     */
    private function cancelRegistrations(Event $event, string $reason): void
    {
        $registrations = Registration::with('team')
            ->where('event_id', $event->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->lockForUpdate()
            ->get();

        $recipients = collect();
        foreach ($registrations as $registration) {
            $members = $registration->status === RegistrationStatus::Confirmed
                ? $registration->members()->with('user')->get()->pluck('user')
                : $registration->team->members()->with('user')->get()->pluck('user');
            $recipients = $recipients->merge($members);

            $registration->status = RegistrationStatus::CancelledByEvent;
            $registration->ended_at = now();
            $registration->end_reason = $reason;
            $registration->save();
        }

        $recipients = $recipients->filter()->unique('id')->values();
        $this->notifier->send($recipients, 'event.cancelled',
            'Мероприятие «'.$event->title.'» отменено. Причина: '.$reason,
            route('events.show', $event, absolute: false));

        DB::afterCommit(function () use ($recipients, $event) {
            foreach ($recipients as $user) {
                // EventCancelledMail реализует ShouldQueue — письмо ставится в очередь
                Mail::to($user->email)->send(new EventCancelledMail($event, $user->name));
            }
        });
    }
}
