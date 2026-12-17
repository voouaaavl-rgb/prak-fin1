{{-- Список команд: поиск, фильтр «есть свободные места», пагинация. --}}
@extends('layouts.app')

@section('title', 'Команды')

@section('content')
    <div class="container page">
        <div class="page-head">
            <div>
                <h1>Команды</h1>
                <p class="muted mb-0">Участвовать в мероприятиях можно только в составе команды: от {{ config('ecocity.min_team_size') }} до {{ $maxSize }} человек.</p>
            </div>
            @can('create', App\Models\Team::class)
                @if (! auth()->user()->membership)
                    <a class="btn" href="{{ route('teams.create') }}">Создать команду</a>
                @endif
            @endcan
        </div>

        <section class="filters" aria-labelledby="flt-title">
            <h2 id="flt-title" class="visually-hidden">Фильтры</h2>
            <form method="GET" action="{{ route('teams.index') }}">
                <div class="field">
                    <label for="flt-q">Поиск по названию</label>
                    <input id="flt-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="50">
                </div>
                <div class="field">
                    <label for="flt-sort">Сортировка</label>
                    <select id="flt-sort" name="sort">
                        @foreach (['name' => 'Название (А–Я)', '-name' => 'Название (Я–А)', '-members' => 'Участников: больше', 'members' => 'Участников: меньше'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'name') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="choice">
                    <input type="checkbox" name="free" value="1" @checked(! empty($filters['free']))>
                    <span>Есть свободные места в команде</span>
                </label>
                @if (auth()->user()->isAdmin())
                    <label class="choice">
                        <input type="checkbox" name="disbanded" value="1" @checked(! empty($filters['disbanded']))>
                        <span>Показывать расформированные</span>
                    </label>
                @endif
                <div class="form-actions">
                    <button type="submit" class="btn">Показать</button>
                    <a href="{{ route('teams.index') }}">Сбросить</a>
                </div>
            </form>
        </section>

        @if ($teams->isEmpty())
            <p class="empty">Команд не найдено.</p>
        @else
            <div class="grid grid-3">
                @foreach ($teams as $team)
                    <article class="card">
                        <h2 class="card-title h3-like"><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h2>
                        @if ($team->isDisbanded())
                            <p><span class="badge badge-muted">Расформирована {{ Fmt::date($team->disbanded_at) }}</span></p>
                        @endif
                        <dl class="dl">
                            <dt>Капитан</dt><dd>{{ $team->captainMembership?->user->name ?? '—' }}</dd>
                            <dt>Участников</dt><dd>{{ $team->members_count }} из {{ $maxSize }}</dd>
                            <dt>Мероприятий</dt><dd>{{ $team->confirmed_events_count }}</dd>
                        </dl>
                    </article>
                @endforeach
            </div>
            {{ $teams->links() }}
        @endif
    </div>
@endsection
