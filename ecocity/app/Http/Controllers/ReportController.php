<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\ReportPeriodRequest;
use App\Models\Event;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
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
