{{-- Список мероприятий: фильтры (направление, даты, статус, свободные места), сортировка, карточки, пагинация. --}}
@extends('layouts.app')

@section('title', 'Экологические мероприятия'.($events->currentPage() > 1 ? ' — страница '.$events->currentPage() : ''))
@section('description', 'Субботники и акции по озеленению в разных районах города. Выберите экологическое мероприятие EcoCity и зарегистрируйте свою команду.')
@section('seo')
    @include('partials.seo', [
        'canonical' => route('events.index').($events->currentPage() > 1 ? '?page='.$events->currentPage() : ''),
        'ogImage' => asset('images/placeholders/park.jpg'),
    ])
@endsection

@section('content')
    <section class="page-banner">
        <div class="container">
            <div class="page-head mb-0">
                <div>
                    <h1>Экологические мероприятия</h1>
                    <p class="lead mb-0">Мы регулярно проводим субботники и акции по озеленению в разных районах города. Выберите интересное мероприятие и узнайте подробности.</p>
                </div>
                @can('create', App\Models\Event::class)
                    <a class="btn" href="{{ route('events.create') }}">Создать мероприятие</a>
                @endcan
            </div>
        </div>
    </section>

    <div class="container page">
        <section class="filters" aria-labelledby="filters-title">
            <h2 id="filters-title" class="visually-hidden">Фильтры</h2>
            <form method="GET" action="{{ route('events.index') }}">
                <div class="field">
                    <label for="flt-q">Поиск по названию и адресу</label>
                    <input id="flt-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="flt-direction">Направление</label>
                    <select id="flt-direction" name="direction">
                        <option value="">Все направления</option>
                        @foreach ($directions as $id => $name)
                            <option value="{{ $id }}" @selected((string) ($filters['direction'] ?? '') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="flt-status">Статус</label>
                    <select id="flt-status" name="status">
                        <option value="">Все статусы</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="flt-sort">Сортировка</label>
                    <select id="flt-sort" name="sort">
                        <option value="date" @selected(($filters['sort'] ?? 'date') === 'date')>По дате проведения</option>
                        <option value="free" @selected(($filters['sort'] ?? '') === 'free')>По количеству свободных мест</option>
                    </select>
                </div>
                <div class="field">
                    <label for="flt-from">Проведение с</label>
                    <input id="flt-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="field">
                    <label for="flt-to">по</label>
                    <input id="flt-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
                </div>
                <label class="choice">
                    <input type="checkbox" name="free" value="1" @checked(! empty($filters['free']))>
                    <span>Только со свободными местами</span>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn">Показать</button>
                    <a href="{{ route('events.index') }}">Сбросить</a>
                </div>
            </form>
        </section>

        <p class="muted" role="status">Найдено: {{ $events->total() }} {{ Fmt::plural($events->total(), 'мероприятие', 'мероприятия', 'мероприятий') }}</p>

        @if ($events->isEmpty())
            <p class="empty">По выбранным условиям мероприятий не найдено. Измените фильтры или сбросьте их.</p>
        @else
            <div class="grid grid-3">
                @foreach ($events as $event)
                    @include('partials.event-card', ['event' => $event, 'teamRegistration' => $teamRegistrations->get($event->id)])
                @endforeach
            </div>
        @endif

        {{ $events->links() }}
    </div>
@endsection
