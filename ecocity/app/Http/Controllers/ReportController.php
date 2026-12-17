<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Http\Requests\ReportPeriodRequest; // ReportPeriodRequest — проверка периода отчёта (по умолчанию ±90 дней от сегодня)
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\ReportService; // ReportService — отчёты
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона
use Symfony\Component\HttpFoundation\StreamedResponse; // StreamedResponse — ответ, который отдаётся по частям (выгрузка CSV)

/** Отчёты для администратора. */
class ReportController extends Controller
{
    /** Сводный отчёт за период и топ волонтёров. */
    public function index(ReportPeriodRequest $request, ReportService $reports): View
    {
        [$from, $to, $fromInput, $toInput] = $request->period();

        return view('reports.index', [
            'summary' => $reports->summary($from, $to),
            'top' => $reports->topVolunteers($from, $to),
            'events' => Event::with('direction')
                ->whereBetween('starts_at', [$from, $to])
                ->where('status', '!=', EventStatus::Draft->value)
                ->orderByDesc('starts_at')
                ->get(),
            'from' => $fromInput,
            'to' => $toInput,
            'statuses' => EventStatus::cases(),
        ]);
    }

    /** Отчёт по одному мероприятию: участники и присутствие. */
    public function event(Event $event, ReportService $reports): View
    {
        Gate::authorize('admin');

        return view('reports.event', ['event' => $event->load('direction')] + $reports->eventReport($event));
    }

    /** CSV: UTF-8 с BOM, разделитель «;», заголовки на русском */
    public function eventCsv(Event $event, ReportService $reports): StreamedResponse
    {
        Gate::authorize('admin');
        $report = $reports->eventReport($event);

        return response()->streamDownload(function () use ($report, $event) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, $row, ';', '"', '');

            $put(['Мероприятие', $event->title]);
            $put(['Дата', Fmt::dt($event->starts_at)]);
            $put(['Статус', $event->status->label()]);
            $put([]);
            $put(['Команда', 'Участник', 'Email', 'Телефон', 'Присутствие']);
            foreach ($report['rows'] as $row) {
                $put([$row->team, $row->user, $row->email, Fmt::phone($row->phone), match ($row->attended) {
                    1, true => 'Присутствовал',
                    0, false => 'Отсутствовал',
                    default => 'Не отмечено',
                }]);
            }
            $put([]);
            $t = $report['totals'];
            $put(['Команд', $t['teams']]);
            $put(['Участников', $t['participants']]);
            $put(['Присутствовали', $t['present']]);
            $put(['Отсутствовали', $t['absent']]);
            $put(['Процент присутствия', $t['attendance'] === null ? '—' : str_replace('.', ',', (string) $t['attendance']).'%']);
            $put(['Заполняемость', str_replace('.', ',', (string) $t['fill']).'%']);
            fclose($out);
        }, 'event-'.$event->id.'-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
