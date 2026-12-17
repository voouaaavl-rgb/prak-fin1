<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditIndexRequest; // AuditIndexRequest — проверка фильтров журнала аудита
use App\Models\AuditLog; // AuditLog — запись журнала аудита
use App\Models\User; // User — модель пользователя, таблица users
use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/**
 * Журнал аудита: только просмотр, записи не изменяются и не удаляются.
 */
class AuditController extends Controller
{
    /** Журнал аудита с фильтрами по пользователю, типу объекта, действию и периоду. */
    public function index(AuditIndexRequest $request): View
    {
        $f = $request->filters();
        $tz = config('ecocity.display_timezone');

        $logs = AuditLog::query()
            ->with('user')
            ->when($f['user'] === 'system', fn ($q) => $q->whereNull('user_id'))
            ->when($f['user'] && ctype_digit((string) $f['user']), fn ($q) => $q->where('user_id', (int) $f['user']))
            ->when($f['type'], fn ($q, $type) => $q->where('subject_type', $type))
            ->when($f['action'], fn ($q, $action) => $q->where('action', $action))
            ->when($f['from'], fn ($q, $from) => $q->where('created_at', '>=', CarbonImmutable::parse($from, $tz)->startOfDay()->utc()))
            ->when($f['to'], fn ($q, $to) => $q->where('created_at', '<=', CarbonImmutable::parse($to, $tz)->endOfDay()->utc()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'filters' => $f,
            // справочники для фильтров — по фактическим значениям в журнале
            'users' => User::whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->select('user_id'))
                ->orderBy('name')->pluck('name', 'id'),
            'types' => AuditLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
