{{-- Сводный отчёт за период: мероприятия по статусам, участники, заполняемость, присутствие, топ волонтёров. --}}
@extends('layouts.app')

@section('title', 'Отчёты')

@section('content')
    <div class="container page">
        <div class="page-head">
            <h1>Отчёты</h1>
        </div>

        <section class="filters" aria-labelledby="period-title">
            <h2 id="period-title" class="visually-hidden">Период</h2>
            <form method="GET" action="{{ route('reports.index') }}">
                <div class="field">
                    <label for="r-from">Период проведения: с</label>
                    <input id="r-from" type="date" name="from" value="{{ $from }}">
                </div>
                <div class="field">
                    <label for="r-to">по</label>
                    <input id="r-to" type="date" name="to" value="{{ $to }}">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Сформировать</button>
                </div>
            </form>
        </section>

        <section class="card mb-1" aria-labelledby="summary-title">
            <h2 id="summary-title" class="card-title">Сводный отчёт по направлениям</h2>
            <p class="hint">{{ Fmt::date(\Carbon\Carbon::parse($from)) }} — {{ Fmt::date(\Carbon\Carbon::parse($to)) }}.
                Заполняемость — средняя по мероприятиям (кроме черновиков и отменённых), присутствие — по отмеченным участникам завершённых мероприятий.</p>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Сводный отчёт">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">Направление</th>
                        @foreach ($statuses as $status)
                            <th scope="col">{{ $status->label() }}</th>
                        @endforeach
                        <th scope="col">Всего</th>
                        <th scope="col">Команд</th>
                        <th scope="col">Участников</th>
                        <th scope="col">Заполняемость</th>
                        <th scope="col">Присутствие</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($summary as $row)
                        <tr>
                            <th scope="row">{{ $row->direction }}</th>
                            @foreach ($statuses as $status)
                                <td>{{ $row->statuses[$status->value] }}</td>
                            @endforeach
                            <td><strong>{{ $row->total }}</strong></td>
                            <td>{{ $row->teams }}</td>
                            <td>{{ $row->participants }}</td>
                            <td>{{ $row->fill === null ? '—' : number_format($row->fill, 1, ',', ' ').' %' }}</td>
                            <td>{{ $row->attendance === null ? '—' : number_format($row->attendance, 1, ',', ' ').' %' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid grid-2">
            <section class="card" aria-labelledby="top-title">
                <h2 id="top-title" class="card-title">Топ-10 волонтёров</h2>
                <p class="hint">По количеству посещённых мероприятий за период.</p>
                @if ($top->isEmpty())
                    <p class="muted mb-0">Нет отметок присутствия за период.</p>
                @else
                    <ol class="top-list">
                        @foreach ($top as $volunteer)
                            <li><span>{{ $volunteer->name }}</span> <strong>{{ $volunteer->visited }}</strong></li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="card" aria-labelledby="events-title">
                <h2 id="events-title" class="card-title">Отчёты по мероприятиям</h2>
                @if ($events->isEmpty())
                    <p class="muted mb-0">Нет мероприятий за период.</p>
                @else
                    <ul class="list-plain list-rows">
                        @foreach ($events as $event)
                            <li>
                                <span>
                                    <a href="{{ route('reports.event', $event) }}">{{ $event->title }}</a>
                                    <br><span class="small muted">{{ Fmt::dt($event->starts_at) }} · {{ $event->status->label() }}</span>
                                </span>
                                <a class="btn btn-sm btn-outline" href="{{ route('reports.event.csv', $event) }}">CSV<span class="visually-hidden"> — {{ $event->title }}</span></a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
