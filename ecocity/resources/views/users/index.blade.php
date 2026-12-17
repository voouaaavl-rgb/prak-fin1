{{-- Список пользователей (администратор): поиск, фильтры, сортировка, блокировка, выгрузка CSV. --}}
@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
    <div class="container page">
        <div class="page-head">
            <h1>Пользователи</h1>
            <a class="btn btn-outline" href="{{ route('users.export', request()->query()) }}">Экспорт в CSV</a>
        </div>

        <section class="filters" aria-labelledby="flt-title">
            <h2 id="flt-title" class="visually-hidden">Фильтры</h2>
            <form method="GET" action="{{ route('users.index') }}">
                <div class="field">
                    <label for="flt-q">Имя, email или телефон</label>
                    <input id="flt-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="flt-team">Команда</label>
                    <select id="flt-team" name="team">
                        <option value="">Все</option>
                        <option value="with" @selected(($filters['team'] ?? '') === 'with')>В команде</option>
                        <option value="without" @selected(($filters['team'] ?? '') === 'without')>Без команды</option>
                    </select>
                </div>
                <div class="field">
                    <label for="flt-status">Статус</label>
                    <select id="flt-status" name="status">
                        <option value="">Все</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Активен</option>
                        <option value="blocked" @selected(($filters['status'] ?? '') === 'blocked')>Заблокирован</option>
                    </select>
                </div>
                <div class="field">
                    <label for="flt-sort">Сортировка</label>
                    <select id="flt-sort" name="sort">
                        @foreach (['name' => 'Имя (А–Я)', '-name' => 'Имя (Я–А)', '-created' => 'Сначала новые', 'created' => 'Сначала старые'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'name') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Показать</button>
                    <a href="{{ route('users.index') }}">Сбросить</a>
                </div>
            </form>
        </section>

        <p class="muted">Найдено: {{ $users->total() }}</p>

        @if ($users->isEmpty())
            <p class="empty">Пользователи не найдены.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Таблица пользователей">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">Имя</th>
                        <th scope="col">Телефон</th>
                        <th scope="col">Email</th>
                        <th scope="col">Команда</th>
                        <th scope="col">Статус</th>
                        <th scope="col">Регистрация</th>
                        <th scope="col"><span class="visually-hidden">Действия</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}@if ($user->isAdmin())<br><span class="badge">Администратор</span>@endif</td>
                            <td class="nowrap">{{ Fmt::phone($user->phone) }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($user->membership)
                                    <a href="{{ route('teams.show', $user->membership->team_id) }}">{{ $user->membership->team->name }}</a>
                                    @if ($user->membership->is_captain) <span class="badge badge-captain">Капитан</span> @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->is_blocked)
                                    <span class="badge badge-danger">Заблокирован</span>
                                    <br><span class="small muted">{{ $user->blocked_reason }}</span>
                                @else
                                    <span class="badge badge-success">Активен</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ Fmt::dt($user->created_at) }}</td>
                            <td>
                                @if ($user->isAdmin())
                                    <span class="muted small">—</span>
                                @elseif ($user->is_blocked)
                                    <form method="POST" action="{{ route('users.unblock', $user) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline">Разблокировать<span class="visually-hidden"> {{ $user->name }}</span></button>
                                    </form>
                                @else
                                    <details class="row-action">
                                        <summary class="btn btn-sm btn-outline">Заблокировать<span class="visually-hidden"> {{ $user->name }}</span></summary>
                                        <form method="POST" action="{{ route('users.block', $user) }}" class="form">
                                            @csrf
                                            <div class="field">
                                                <label for="reason-{{ $user->id }}">Причина блокировки</label>
                                                <input id="reason-{{ $user->id }}" type="text" name="reason" required minlength="5" maxlength="500">
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-danger">Заблокировать</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @error('reason')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror
            {{ $users->links() }}
        @endif
    </div>
@endsection
