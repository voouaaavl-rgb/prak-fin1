{{-- Список заявок волонтёров (администратор): фильтр по статусу, поиск, пагинация. --}}
@extends('layouts.app')

@section('title', 'Заявки волонтёров')

@section('content')
    <div class="container page">
        <div class="page-head">
            <h1>Заявки волонтёров</h1>
        </div>

        <section class="filters" aria-labelledby="flt-title">
            <h2 id="flt-title" class="visually-hidden">Фильтры</h2>
            <form method="GET" action="{{ route('applications.index') }}">
                <div class="field">
                    <label for="flt-status">Статус</label>
                    <select id="flt-status" name="status">
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                        <option value="all" @selected($status === 'all')>Все</option>
                    </select>
                </div>
                <div class="field">
                    <label for="flt-q">Поиск по имени и email</label>
                    <input id="flt-q" type="search" name="q" value="{{ $search }}" maxlength="100">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Показать</button>
                    <a href="{{ route('applications.index') }}">Сбросить</a>
                </div>
            </form>
        </section>

        @if ($applications->isEmpty())
            <p class="empty">Заявок не найдено.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Таблица заявок">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">№</th>
                        <th scope="col">Имя и фамилия</th>
                        <th scope="col">Email</th>
                        <th scope="col">Формат</th>
                        <th scope="col">Направление</th>
                        <th scope="col">Подана</th>
                        <th scope="col">Статус</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($applications as $application)
                        <tr>
                            <td>{{ $application->id }}</td>
                            <td><a href="{{ route('applications.show', $application) }}">{{ $application->full_name }}</a></td>
                            <td>{{ $application->email }}</td>
                            <td>{{ $application->participation->label() }}@if ($application->team_name)<br><span class="muted small">«{{ $application->team_name }}»</span>@endif</td>
                            <td>{{ $application->direction->name }}</td>
                            <td class="nowrap">{{ Fmt::dt($application->created_at) }}</td>
                            <td><span class="badge badge-{{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $applications->links() }}
        @endif
    </div>
@endsection
