{{-- Журнал аудита (администратор): фильтры по пользователю, типу, действию и датам; записи только для чтения. --}}
@extends('layouts.app')

@section('title', 'Журнал аудита')

@section('content')
    <div class="container page">
        <div class="page-head">
            <div>
                <h1>Журнал аудита</h1>
                <p class="muted mb-0">Записи журнала нельзя изменить или удалить. Время — по Астане.</p>
            </div>
        </div>

        <section class="filters" aria-labelledby="flt-title">
            <h2 id="flt-title" class="visually-hidden">Фильтры</h2>
            <form method="GET" action="{{ route('audit.index') }}">
                <div class="field">
                    <label for="flt-user">Пользователь</label>
                    <select id="flt-user" name="user">
                        <option value="">Все</option>
                        <option value="system" @selected($filters['user'] === 'system')>Система</option>
                        @foreach ($users as $id => $name)
                            <option value="{{ $id }}" @selected((string) $filters['user'] === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="flt-type">Тип объекта</label>
                    <select id="flt-type" name="type">
                        <option value="">Все</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ App\Models\AuditLog::TYPES[$type] ?? $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="flt-action">Действие</label>
                    <select id="flt-action" name="action">
                        <option value="">Все</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ App\Models\AuditLog::ACTIONS[$action] ?? $action }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="flt-from">С</label>
                    <input id="flt-from" type="date" name="from" value="{{ $filters['from'] }}">
                </div>
                <div class="field">
                    <label for="flt-to">По</label>
                    <input id="flt-to" type="date" name="to" value="{{ $filters['to'] }}">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Показать</button>
                    <a href="{{ route('audit.index') }}">Сбросить</a>
                </div>
            </form>
        </section>

        <p class="muted">Найдено записей: {{ $logs->total() }}</p>

        @if ($logs->isEmpty())
            <p class="empty">Записей не найдено.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Журнал аудита">
                <table class="table table-audit">
                    <thead>
                    <tr>
                        <th scope="col">Дата и время</th>
                        <th scope="col">Пользователь</th>
                        <th scope="col">Действие</th>
                        <th scope="col">Объект</th>
                        <th scope="col">Изменения</th>
                        <th scope="col">IP</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="nowrap">{{ Fmt::dt($log->created_at) }}</td>
                            <td>{{ $log->user?->name ?? 'Система' }}</td>
                            <td>{{ $log->actionLabel() }}<br><code class="small">{{ $log->action }}</code></td>
                            <td>{{ $log->subject_type ? $log->typeLabel().' №'.$log->subject_id : '—' }}</td>
                            <td class="small">
                                @if ($log->old_values)
                                    <div><span class="muted">было:</span> <code class="json">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                @endif
                                @if ($log->new_values)
                                    <div><span class="muted">стало:</span> <code class="json">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                @endif
                                @if (! $log->old_values && ! $log->new_values) — @endif
                            </td>
                            <td class="nowrap small">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        @endif
    </div>
@endsection
