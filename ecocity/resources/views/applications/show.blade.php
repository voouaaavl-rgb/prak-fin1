{{-- Карточка заявки волонтёра с кнопками «Одобрить» и «Отклонить» (с причиной). --}}
@extends('layouts.app')

@section('title', 'Заявка волонтёра №'.$application->id)

@section('content')
    <div class="container page">
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('applications.index') }}">Заявки волонтёров</a> / <span>№{{ $application->id }}</span>
        </nav>
        <div class="page-head">
            <h1>Заявка волонтёра №{{ $application->id }}</h1>
            <span class="badge badge-{{ $application->status->badge() }}">{{ $application->status->label() }}</span>
        </div>

        <div class="layout-aside">
            <section class="card" aria-labelledby="app-data">
                <h2 id="app-data" class="card-title">Данные заявки</h2>
                <dl class="dl">
                    <dt>Имя и фамилия</dt><dd>{{ $application->full_name }}</dd>
                    <dt>Электронная почта</dt><dd>{{ $application->email }}</dd>
                    <dt>Телефон</dt><dd>{{ Fmt::phone($application->phone) }}</dd>
                    <dt>Формат участия</dt><dd>{{ $application->participation->label() }}</dd>
                    @if ($application->team_name)<dt>Название команды</dt><dd>{{ $application->team_name }}</dd>@endif
                    <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                    <dt>Удобное время</dt><dd>{{ implode(', ', $application->timeSlotLabels()) }}</dd>
                    <dt>Комментарий</dt><dd class="pre-line">{{ $application->comment ?: '—' }}</dd>
                    <dt>Подана</dt><dd>{{ Fmt::dt($application->created_at) }}</dd>
                    @if ($application->reviewed_at)
                        <dt>Рассмотрена</dt><dd>{{ Fmt::dt($application->reviewed_at) }} — {{ $application->reviewer?->name ?? '—' }}</dd>
                    @endif
                    @if ($application->reject_reason)
                        <dt>Причина отклонения</dt><dd class="pre-line">{{ $application->reject_reason }}</dd>
                    @endif
                    @if ($application->user)
                        <dt>Создан пользователь</dt><dd>{{ $application->user->name }} ({{ $application->user->email }})</dd>
                    @endif
                </dl>
            </section>

            <aside class="stack">
                @if ($application->status === App\Enums\VolunteerApplicationStatus::Pending)
                    <section class="card" aria-labelledby="approve-title">
                        <h2 id="approve-title" class="card-title">Одобрить</h2>
                        <p class="small muted">Будет создан пользователь с временным паролем (письмо заявителю). Если указана существующая команда — от его имени будет подана заявка на вступление.</p>
                        <form method="POST" action="{{ route('applications.approve', $application) }}">
                            @csrf
                            <button type="submit" class="btn btn-block">Одобрить заявку</button>
                        </form>
                    </section>
                    <section class="card" aria-labelledby="reject-title">
                        <h2 id="reject-title" class="card-title">Отклонить</h2>
                        <form method="POST" action="{{ route('applications.reject', $application) }}" class="form" novalidate>
                            @csrf
                            <x-textarea name="reason" label="Причина отклонения" required rows="4" minlength="10" maxlength="1000"
                                        hint="Не менее 10 символов, будет отправлена заявителю" />
                            <button type="submit" class="btn btn-danger btn-block">Отклонить заявку</button>
                        </form>
                    </section>
                @else
                    <section class="card">
                        <p class="mb-0">Заявка уже рассмотрена, повторное рассмотрение невозможно.</p>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
