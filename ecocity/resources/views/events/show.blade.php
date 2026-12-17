@extends('layouts.app')

@section('title', $event->title)
@section('description', $event->metaDescription())
@section('seo')
    @include('partials.seo', [
        'canonical' => route('events.show', $event),
        'ogType' => 'article',
        'ogTitle' => $event->title,
        'ogDescription' => $event->metaDescription(),
        'ogImage' => $event->imageUrl('full'),
    ])
@endsection

@section('content')
    @php($free = max(0, $event->max_participants - $occupied))
    <div class="container page">
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('events.index') }}">Мероприятия</a> / <span>{{ $event->title }}</span>
        </nav>

        <div class="page-head">
            <div>
                <div class="btn-row mb-1">
                    <span class="badge badge-{{ $event->status->badge() }}">{{ $event->status->label() }}</span>
                    <span class="badge">{{ $event->direction->name }}</span>
                </div>
                <h1>{{ $event->title }}</h1>
            </div>
            @includeWhen(View::exists('events.partials.admin-buttons'), 'events.partials.admin-buttons')
        </div>

        <div class="layout-aside">
            <div class="stack">
                <img class="event-hero-img" src="{{ $event->imageUrl('full') }}" alt="Иллюстрация мероприятия «{{ $event->title }}»" width="1200" height="675">

                @if ($event->status === App\Enums\EventStatus::Cancelled)
                    <div class="flash flash-error" role="note">
                        <p><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</p>
                    </div>
                @endif

                <section class="card" aria-labelledby="about-event">
                    <h2 id="about-event" class="card-title">О мероприятии</h2>
                    <p class="pre-line">{{ $event->description }}</p>
                </section>

                <section class="card" aria-labelledby="teams-title">
                    <h2 id="teams-title" class="card-title">Зарегистрированные команды</h2>
                    @if ($confirmed->isEmpty())
                        <p class="muted">Пока нет команд с подтверждённой регистрацией.</p>
                    @else
                        <ul class="list-plain list-rows">
                            @foreach ($confirmed as $registration)
                                <li>
                                    <span>{{ $registration->team->name }}</span>
                                    <span class="muted">{{ $registration->members_count }} {{ Fmt::plural($registration->members_count, 'участник', 'участника', 'участников') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-1 mb-0"><strong>Лист ожидания:</strong> {{ $waitlist->count() }} {{ Fmt::plural($waitlist->count(), 'команда', 'команды', 'команд') }}</p>
                </section>

                @includeWhen(View::exists('events.partials.admin-panel'), 'events.partials.admin-panel')
            </div>

            <aside class="stack">
                <section class="card" aria-labelledby="details-title">
                    <h2 id="details-title" class="card-title">Детали</h2>
                    <dl class="dl">
                        <dt>Дата</dt><dd>{{ Fmt::date($event->starts_at) }}</dd>
                        <dt>Время</dt><dd>{{ Fmt::time($event->starts_at) }}–{{ Fmt::time($event->ends_at) }}</dd>
                        <dt>Продолжительность</dt><dd>{{ Fmt::duration($event->starts_at, $event->ends_at) }}</dd>
                        <dt>Место</dt><dd>{{ $event->address }}</dd>
                        <dt>Регистрация</dt><dd>{{ Fmt::dt($event->registration_starts_at) }} — {{ Fmt::dt($event->registration_ends_at) }}</dd>
                        <dt>Места</dt><dd>занято {{ $occupied }}, свободно {{ $free }} из {{ $event->max_participants }}</dd>
                    </dl>
                    <progress class="seats-bar mt-1" max="{{ $event->max_participants }}" value="{{ min($occupied, $event->max_participants) }}" aria-label="Заполненность мест"></progress>
                </section>

                <section class="card" aria-labelledby="participation-title">
                    <h2 id="participation-title" class="card-title">Участие</h2>
                    @if ($event->status === App\Enums\EventStatus::Open && $event->registrationNotStarted())
                        <p>Регистрация начнётся {{ Fmt::dt($event->registration_starts_at) }}</p>
                    @endif
                    @if (View::exists('events.partials.participation'))
                        @include('events.partials.participation')
                    @else
                        @guest
                            <p>Участие возможно только в составе команды. <a href="{{ route('login') }}">Войдите</a>, чтобы зарегистрировать свою команду.</p>
                        @endguest
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection
