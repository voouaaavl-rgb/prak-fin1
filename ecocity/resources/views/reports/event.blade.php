{{-- Отчёт по мероприятию: команды, участники, присутствие, ссылка на выгрузку CSV. --}}
@extends('layouts.app')

@section('title', 'Отчёт: '.$event->title)

@section('content')
    <div class="container page">
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('reports.index') }}">Отчёты</a> / <span>{{ $event->title }}</span>
        </nav>
        <div class="page-head">
            <div>
                <h1>{{ $event->title }}</h1>
                <p class="muted mb-0">{{ $event->direction->name }} · {{ Fmt::dt($event->starts_at) }} ·
                    <span class="badge badge-{{ $event->status->badge() }}">{{ $event->status->label() }}</span></p>
            </div>
            <div class="btn-row">
                <a class="btn" href="{{ route('reports.event.csv', $event) }}">Экспорт в CSV</a>
                <a class="btn btn-outline" href="{{ route('events.show', $event) }}">Страница мероприятия</a>
            </div>
        </div>

        <div class="stats-grid mb-1">
            <div class="card stat"><span class="stat-value">{{ $totals['teams'] }}</span><span class="stat-label">команд</span></div>
            <div class="card stat"><span class="stat-value">{{ $totals['participants'] }}</span><span class="stat-label">участников из {{ $event->max_participants }}</span></div>
            <div class="card stat"><span class="stat-value">{{ $totals['present'] }}</span><span class="stat-label">присутствовали</span></div>
            <div class="card stat"><span class="stat-value">{{ $totals['attendance'] === null ? '—' : number_format($totals['attendance'], 1, ',', ' ').' %' }}</span><span class="stat-label">присутствие</span></div>
        </div>

        <section class="card" aria-labelledby="members-title">
            <h2 id="members-title" class="card-title">Участники (снимок состава)</h2>
            @if ($rows->isEmpty())
                <p class="muted mb-0">Нет подтверждённых регистраций.</p>
            @else
                <div class="table-wrap" tabindex="0" role="region" aria-label="Участники мероприятия">
                    <table class="table">
                        <thead>
                        <tr><th scope="col">Команда</th><th scope="col">Участник</th><th scope="col">Email</th><th scope="col">Телефон</th><th scope="col">Присутствие</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row->team }}</td>
                                <td>{{ $row->user }}</td>
                                <td>{{ $row->email }}</td>
                                <td class="nowrap">{{ Fmt::phone($row->phone) }}</td>
                                <td>
                                    @if ($row->attended === null)
                                        <span class="muted">Не отмечено</span>
                                    @elseif ($row->attended)
                                        <span class="badge badge-success">Присутствовал</span>
                                    @else
                                        <span class="badge badge-danger">Отсутствовал</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-1 mb-0 small">Отсутствовали: {{ $totals['absent'] }}, не отмечено: {{ $totals['not_marked'] }}, заполняемость: {{ number_format($totals['fill'], 1, ',', ' ') }} %.</p>
            @endif
        </section>
    </div>
@endsection
