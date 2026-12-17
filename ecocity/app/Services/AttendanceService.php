<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\RegistrationMember; // RegistrationMember — модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/**
 * Отметка присутствия участников завершённого мероприятия (раздел 8.6).
 */
class AttendanceService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private AuditLogger $audit,
        private StatsService $stats,
    ) {}

    /** Отметки можно менять в течение attendance_edit_days после окончания */
    public function isEditable(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lte($event->ends_at->copy()->addDays((int) config('ecocity.attendance_edit_days')));
    }

    /**
     * Сохранение всех отметок одним запросом.
     *
     * @param  list<int>  $attendedMemberIds  id записей снимка с отметкой «присутствовал»
     */
    public function save(Event $event, array $attendedMemberIds, User $admin): int
    {
        if (! $this->isEditable($event)) {
            throw new BusinessRuleException($event->status === EventStatus::Completed
                ? 'Срок изменения отметок присутствия истёк — доступен только просмотр.'
                : 'Отмечать присутствие можно только для завершённого мероприятия.');
        }

        $changed = DB::transaction(function () use ($event, $attendedMemberIds, $admin) {
            $members = RegistrationMember::query()
                ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
                ->where('registrations.event_id', $event->id)
                ->where('registrations.status', RegistrationStatus::Confirmed->value)
                ->select('registration_members.*')
                ->lockForUpdate()
                ->get();

            $attended = array_flip(array_map('intval', $attendedMemberIds));
            $changes = [];
            foreach ($members as $member) {
                $value = isset($attended[$member->id]);
                if ($member->attended !== $value) {
                    $changes[$member->user_id] = $value;
                }
                $member->attended = $value;
                $member->attendance_marked_at = now();
                $member->save();
            }

            $this->audit->log('event.attendance_marked', $event, [], [
                'attended' => count($attended),
                'total' => $members->count(),
                'changes' => $changes,
            ], $admin);

            return count($changes);
        });

        // статистика «EcoCity в цифрах» учитывает присутствие
        $this->stats->flush();

        return $changed;
    }
}
