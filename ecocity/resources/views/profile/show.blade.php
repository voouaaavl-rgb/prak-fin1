{{-- Профиль пользователя: имя, email, телефон, команда, анкета волонтёра. --}}
@extends('layouts.app')

@section('title', 'Профиль')

@section('content')
    <div class="container page">
        <div class="page-head">
            <h1>Профиль</h1>
            <a class="btn btn-outline" href="{{ route('profile.password.edit') }}">Сменить пароль</a>
        </div>

        <div class="layout-aside">
            <div class="stack">
                <section class="card" aria-labelledby="my-data">
                    <h2 id="my-data" class="card-title">Мои данные</h2>
                    <dl class="dl">
                        <dt>Имя</dt><dd>{{ $user->name }}</dd>
                        <dt>Телефон</dt><dd>{{ $user->formattedPhone() }}</dd>
                        <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
                        <dt>Дата регистрации</dt><dd>{{ Fmt::dt($user->created_at) }}</dd>
                        <dt>Роль</dt><dd>{{ $user->role->label() }}</dd>
                        <dt>Команда</dt>
                        <dd>
                            @if ($membership && Route::has('teams.show'))
                                <a href="{{ route('teams.show', $membership->team) }}">{{ $membership->team->name }}</a>
                                @if ($membership->is_captain) <span class="badge badge-captain">Капитан</span> @endif
                            @elseif ($membership)
                                {{ $membership->team->name }}
                                @if ($membership->is_captain) <span class="badge badge-captain">Капитан</span> @endif
                            @else
                                <span class="muted">Не состоит в команде</span>
                            @endif
                        </dd>
                    </dl>
                </section>

                <section class="card" aria-labelledby="my-events">
                    <h2 id="my-events" class="card-title">Мои мероприятия</h2>
                    <h3>Предстоящие</h3>
                    @forelse ($events['upcoming'] as $row)
                        @php($event = $row->registration->event)
                        <ul class="list-plain list-rows">
                            <li>
                                <span>
                                    @if (Route::has('events.show'))
                                        <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                                    @else
                                        {{ $event->title }}
                                    @endif
                                    <span class="muted small">· {{ Fmt::dt($event->starts_at) }} · {{ $event->address }}</span>
                                </span>
                                <span class="badge badge-{{ $event->status->badge() }}">{{ $event->status->label() }}</span>
                            </li>
                        </ul>
                    @empty
                        <p class="muted">Нет предстоящих мероприятий, в составе которых вы зарегистрированы.</p>
                    @endforelse

                    <h3 class="mt-1">История участия</h3>
                    @forelse ($events['history'] as $row)
                        @php($event = $row->registration->event)
                        <ul class="list-plain list-rows">
                            <li>
                                <span>
                                    {{ $event->title }}
                                    <span class="muted small">· {{ Fmt::date($event->starts_at) }} · команда «{{ $row->registration->team->name }}»</span>
                                </span>
                                @if ($row->attended === true)
                                    <span class="badge badge-success">Присутствовал</span>
                                @elseif ($row->attended === false)
                                    <span class="badge badge-danger">Отсутствовал</span>
                                @else
                                    <span class="badge badge-muted">Не отмечено</span>
                                @endif
                            </li>
                        </ul>
                    @empty
                        <p class="muted">Пока нет завершённых мероприятий.</p>
                    @endforelse
                </section>

                @if ($preferences)
                    <section class="card" aria-labelledby="my-prefs">
                        <h2 id="my-prefs" class="card-title">Предпочтения из заявки волонтёра</h2>
                        <dl class="dl">
                            <dt>Формат участия</dt><dd>{{ $preferences->participation->label() }}</dd>
                            @if ($preferences->team_name)<dt>Команда в заявке</dt><dd>{{ $preferences->team_name }}</dd>@endif
                            <dt>Направление</dt><dd>{{ $preferences->direction->name }}</dd>
                            <dt>Удобное время</dt><dd>{{ implode(', ', $preferences->timeSlotLabels()) }}</dd>
                        </dl>
                    </section>
                @endif
            </div>

            <aside>
                <section class="card" aria-labelledby="edit-profile">
                    <h2 id="edit-profile" class="card-title">Редактировать</h2>
                    <form method="POST" action="{{ route('profile.update') }}" class="form" novalidate>
                        @csrf
                        @method('PUT')
                        <x-field name="name" label="Имя" :value="$user->name" required maxlength="100" autocomplete="name" />
                        <x-field name="phone" type="tel" label="Телефон" :value="$user->formattedPhone()" required autocomplete="tel" />
                        <x-field name="email" type="email" label="Электронная почта" :value="$user->email" required autocomplete="email" />
                        <button type="submit" class="btn">Сохранить</button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
@endsection
