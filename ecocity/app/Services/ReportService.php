<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/**
 * Отчёты (раздел 10). Все показатели считаются агрегирующими
 * SQL-запросами (GROUP BY), без перебора записей в PHP.
 */
class ReportService
{
    /**
     * Сводка по направлениям за период (по дате проведения).
     *
     * @return Collection<int, object>
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $confirmed = RegistrationStatus::Confirmed->value;
        $inPeriod = fn ($q) => $q->whereBetween('events.starts_at', [$from, $to]);

        // мероприятия по статусам
        $byStatus = DB::table('events')
            ->tap($inPeriod)
            ->groupBy('direction_id', 'status')
            ->select('direction_id', 'status', DB::raw('COUNT(*) AS cnt'))
            ->get()
            ->groupBy('direction_id');

        // уникальные команды и участники подтверждённых регистраций
        $people = DB::table('events')
            ->tap($inPeriod)
            ->join('registrations', 'registrations.event_id', '=', 'events.id')
            ->leftJoin('registration_members', 'registration_members.registration_id', '=', 'registrations.id')
            ->where('registrations.status', $confirmed)
            ->groupBy('events.direction_id')
            ->select('events.direction_id',
                DB::raw('COUNT(DISTINCT registrations.team_id) AS teams'),
                DB::raw('COUNT(DISTINCT registration_members.user_id) AS participants'))
            ->get()
            ->keyBy('direction_id');

        // средняя заполняемость: занятые места / лимит по каждому мероприятию
        $occupied = DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.status', $confirmed)
            ->groupBy('registrations.event_id')
            ->select('registrations.event_id', DB::raw('COUNT(*) AS occ'));

        $fill = DB::table('events')
            ->tap($inPeriod)
            ->whereNotIn('events.status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->leftJoinSub($occupied, 'o', 'o.event_id', '=', 'events.id')
            ->groupBy('events.direction_id')
            ->select('events.direction_id', DB::raw('ROUND(AVG(COALESCE(o.occ, 0) / events.max_participants) * 100, 1) AS fill'))
            ->get()
            ->keyBy('direction_id');

        // процент присутствия на завершённых мероприятиях (по отмеченным участникам)
        $attendance = DB::table('events')
            ->tap($inPeriod)
            ->where('events.status', EventStatus::Completed->value)
            ->join('registrations', 'registrations.event_id', '=', 'events.id')
            ->join('registration_members', 'registration_members.registration_id', '=', 'registrations.id')
            ->where('registrations.status', $confirmed)
            ->whereNotNull('registration_members.attended')
            ->groupBy('events.direction_id')
            ->select('events.direction_id', DB::raw('ROUND(AVG(registration_members.attended) * 100, 1) AS attendance'))
            ->get()
            ->keyBy('direction_id');

        return Direction::orderBy('sort')->get()->map(function (Direction $direction) use ($byStatus, $people, $fill, $attendance) {
            $statuses = collect(EventStatus::cases())->mapWithKeys(fn (EventStatus $s) => [
                $s->value => (int) ($byStatus->get($direction->id)?->firstWhere('status', $s->value)?->cnt ?? 0),
            ]);

            return (object) [
                'direction' => $direction->name,
                'statuses' => $statuses,
                'total' => $statuses->sum(),
                'teams' => (int) ($people[$direction->id]->teams ?? 0),
                'participants' => (int) ($people[$direction->id]->participants ?? 0),
                'fill' => isset($fill[$direction->id]) ? (float) $fill[$direction->id]->fill : null,
                'attendance' => isset($attendance[$direction->id]) ? (float) $attendance[$direction->id]->attendance : null,
            ];
        });
    }

    /**
     * Топ-10 волонтёров по количеству посещённых мероприятий за период.
     *
     * @return Collection<int, object>
     */
    public function topVolunteers(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->join('users', 'users.id', '=', 'registration_members.user_id')
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->where('events.status', EventStatus::Completed->value)
            ->where('registration_members.attended', true)
            ->whereBetween('events.starts_at', [$from, $to])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->select('users.id', 'users.name', 'users.email', DB::raw('COUNT(DISTINCT events.id) AS visited'))
            ->orderByDesc('visited')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Отчёт по мероприятию: команды, участники снимка, отметки присутствия.
     *
     * @return array{rows: Collection<int, object>, totals: array<string, int|float|null>}
     */
    public function eventReport(Event $event): array
    {
        $rows = DB::table('registrations')
            ->join('teams', 'teams.id', '=', 'registrations.team_id')
            ->join('registration_members', 'registration_members.registration_id', '=', 'registrations.id')
            ->join('users', 'users.id', '=', 'registration_members.user_id')
            ->where('registrations.event_id', $event->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->orderBy('teams.name')
            ->orderBy('users.name')
            ->select('teams.name AS team', 'users.name AS user', 'users.email', 'users.phone', 'registration_members.attended')
            ->get();

        $marked = $rows->whereNotNull('attended');
        $present = $marked->where('attended', 1)->count();

        return [
            'rows' => $rows,
            'totals' => [
                'teams' => $rows->pluck('team')->unique()->count(),
                'participants' => $rows->count(),
                'present' => $present,
                'absent' => $marked->count() - $present,
                'not_marked' => $rows->count() - $marked->count(),
                'attendance' => $marked->count() > 0 ? round($present / $marked->count() * 100, 1) : null,
                'fill' => round($rows->count() / $event->max_participants * 100, 1),
            ],
        ];
    }
}
