{{-- Форма создания и редактирования мероприятия (администратор). Скрытое поле version — для оптимистической блокировки. --}}
@extends('layouts.app')

@section('title', $event ? 'Редактирование: '.$event->title : 'Новое мероприятие')

@section('content')
    @php($locked = $event && in_array($event->status, [App\Enums\EventStatus::Closed, App\Enums\EventStatus::Completed, App\Enums\EventStatus::Cancelled], true))
    <div class="container page">
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('events.index') }}">Мероприятия</a> /
            @if ($event)
                <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a> / <span>Редактирование</span>
            @else
                <span>Новое мероприятие</span>
            @endif
        </nav>

        <div class="card">
            <h1>{{ $event ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>
            @if ($event)
                <p class="muted">Статус: <span class="badge badge-{{ $event->status->badge() }}">{{ $event->status->label() }}</span>
                    — статус меняется отдельной формой на странице мероприятия.</p>
                @if ($locked)
                    <div class="flash flash-info" role="note"><p>В этом статусе нельзя изменить дату, время проведения и лимит участников.</p></div>
                @endif
            @else
                <p class="muted">Мероприятие создаётся в статусе «Черновик» и видно только администраторам.</p>
            @endif

            <form method="POST" action="{{ $event ? route('events.update', $event) : route('events.store') }}"
                  enctype="multipart/form-data" class="form" novalidate>
                @csrf
                @if ($event)
                    @method('PUT')
                    <input type="hidden" name="version" value="{{ old('version', $event->version) }}">
                @endif

                <div class="grid grid-2">
                    <x-field name="title" label="Название" :value="$event?->title" required minlength="5" maxlength="150" />
                    <x-select name="direction_id" label="Направление деятельности" :options="$directions" :value="$event?->direction_id" placeholder="Выберите направление" required />
                </div>

                <x-textarea name="description" label="Описание" :value="$event?->description" required rows="8" minlength="50" maxlength="10000"
                            hint="От 50 до 10 000 символов" />

                <div class="grid grid-2">
                    <x-field type="datetime-local" name="starts_at" label="Начало мероприятия" :value="Fmt::input($event?->starts_at)" required :readonly="$locked" />
                    <x-field type="datetime-local" name="ends_at" label="Окончание мероприятия" :value="Fmt::input($event?->ends_at)" required :readonly="$locked"
                             hint="Не более {{ config('ecocity.event_max_duration_hours') }} часов" />
                    <x-field type="datetime-local" name="registration_starts_at" label="Начало регистрации" :value="Fmt::input($event?->registration_starts_at)" required />
                    <x-field type="datetime-local" name="registration_ends_at" label="Окончание регистрации" :value="Fmt::input($event?->registration_ends_at)" required
                             hint="Не позже начала мероприятия" />
                </div>
                <p class="hint">Время указывается по Астане ({{ config('ecocity.display_timezone') }}).</p>

                <div class="grid grid-2">
                    <x-field name="address" label="Адрес места проведения" :value="$event?->address" required maxlength="255" />
                    <x-field type="number" name="max_participants" label="Максимальное количество участников" :value="$event?->max_participants" required
                             min="{{ config('ecocity.min_team_size') }}" max="{{ config('ecocity.event_max_participants') }}" :readonly="$locked"
                             hint="От {{ config('ecocity.min_team_size') }} до {{ config('ecocity.event_max_participants') }}" />
                </div>

                <div class="field">
                    @if ($event)
                        <img class="event-form-img" src="{{ $event->imageUrl('thumb') }}" alt="Текущее изображение мероприятия" width="400" height="225">
                    @endif
                </div>
                <x-field type="file" name="image" label="Изображение" accept="image/jpeg,image/png,image/webp"
                         hint="JPEG, PNG или WebP, до 2 МБ, не менее 800×450 px. Будет обрезано до 16:9." />
                @if ($event?->image)
                    <label class="choice">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        <span>Удалить изображение</span>
                    </label>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn">{{ $event ? 'Сохранить' : 'Создать мероприятие' }}</button>
                    <a href="{{ $event ? route('events.show', $event) : route('events.index') }}">Отмена</a>
                </div>
            </form>
        </div>
    </div>
@endsection
