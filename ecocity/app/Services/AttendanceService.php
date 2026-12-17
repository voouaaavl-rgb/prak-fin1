<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Отметка присутствия участников завершённого мероприятия (раздел 8.6).
 */
class AttendanceService
{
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
