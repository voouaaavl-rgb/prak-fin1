{{-- Форма «Как стать волонтёром»: данные заявителя, направление, формат участия, удобное время. --}}
@extends('layouts.app')

@section('title', 'Как стать волонтёром')
@section('description', 'Пять шагов, чтобы присоединиться к сообществу волонтёров EcoCity: подайте заявку, создайте команду или вступите в существующую.')
@section('seo')
    @include('partials.seo', ['canonical' => route('volunteer'), 'ogImage' => asset('images/volunteer.jpg')])
@endsection

@section('content')
    <section class="page-banner">
        <div class="container">
            <h1>Как стать волонтёром</h1>
            <p class="lead">Присоединиться к сообществу EcoCity просто — достаточно пяти шагов.</p>
        </div>
    </section>

    <div class="container page">
        <div class="layout-aside">
            <section aria-labelledby="steps-title">
                <h2 id="steps-title">Инструкция для волонтёров</h2>
                <ol class="steps">
                    <li><div><strong>Познакомьтесь с EcoCity.</strong> Узнайте о <a href="{{ route('about') }}">направлениях и принципах</a> нашей работы.</div></li>
                    <li><div><strong>Подайте предварительную заявку</strong> на вступление в сообщество волонтёров — или сразу <a href="{{ route('register') }}">зарегистрируйтесь на платформе</a>.</div></li>
                    <li><div><strong>Создайте команду или присоединитесь к существующей</strong> — с друзьями, коллегами или однокурсниками.</div></li>
                    <li><div><strong>Выберите подходящее мероприятие</strong> — в удобное время и в удобном районе: <a href="{{ route('events.index') }}">все мероприятия</a>.</div></li>
                    <li><div><strong>Примите участие в мероприятии в составе команды</strong> — инвентарь и инструктаж мы обеспечим.</div></li>
                </ol>
            </section>

            <aside>
                @auth
                    <section class="card" aria-labelledby="member-title">
                        <h2 id="member-title" class="card-title">Вы уже участник сообщества</h2>
                        <p>У вас есть учётная запись EcoCity, поэтому заявка не нужна. Найдите команду или создайте свою, чтобы участвовать в мероприятиях.</p>
                        @if (Route::has('teams.index'))
                            <a class="btn" href="{{ route('teams.index') }}">Перейти к командам</a>
                        @endif
                    </section>
                @else
                    <section class="card" aria-labelledby="form-title">
                        <h2 id="form-title" class="card-title">Предварительная заявка волонтёра</h2>
                        <p class="muted small">Поля, отмеченные звёздочкой (<span class="req">*</span>), обязательны для заполнения.</p>

                        @if ($errors->any())
                            <div class="flash flash-error" role="alert">
                                <p>Проверьте правильность заполнения формы — ошибки указаны рядом с полями.</p>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('volunteer.store') }}" class="form" novalidate>
                            @csrf
                            <x-field name="full_name" label="Имя и фамилия" required maxlength="100" autocomplete="name"
                                     hint="Например: Айгерим Садыкова" />
                            <x-field name="email" type="email" label="Электронная почта" required autocomplete="email"
                                     hint="name@example.com" />
                            @if (session(\App\Http\Requests\VolunteerApplicationRequest::EMAIL_HAS_ACCOUNT))
                                <p class="small mb-0"><a href="{{ route('login') }}">Войти в существующую учётную запись</a></p>
                            @endif
                            <x-field name="phone" type="tel" label="Номер телефона" required autocomplete="tel"
                                     hint="+7 (700) 000-00-00" />

                            <fieldset @error('participation') aria-describedby="f-participation-error" @enderror>
                                <legend>Формат участия <span class="req" aria-hidden="true">*</span></legend>
                                <div class="choice-row">
                                    @foreach ($formats as $format)
                                        <label class="choice">
                                            <input type="radio" name="participation" value="{{ $format->value }}" required
                                                   @checked(old('participation') === $format->value)>
                                            <span>{{ $format->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <x-error name="participation" />
                            </fieldset>

                            <x-field name="team_name" label="Название команды" maxlength="50"
                                     hint="Заполните, если участвуете в составе команды" />

                            <x-select name="direction_id" label="Предпочтительное направление" :options="$directions"
                                      placeholder="Выберите направление" required />

                            <fieldset aria-describedby="f-time_slots-hint @error('time_slots') f-time_slots-error @enderror">
                                <legend>Удобное время для участия <span class="req" aria-hidden="true">*</span></legend>
                                <p class="hint" id="f-time_slots-hint">Выберите один или несколько вариантов.</p>
                                @foreach ($slots as $slot)
                                    <label class="choice">
                                        <input type="checkbox" name="time_slots[]" value="{{ $slot->value }}"
                                               @checked(in_array($slot->value, (array) old('time_slots', []), true))>
                                        <span>{{ $slot->label() }}</span>
                                    </label>
                                @endforeach
                                <x-error name="time_slots" />
                            </fieldset>

                            <x-textarea name="comment" label="Комментарий" maxlength="1000" rows="4"
                                        hint="Необязательно, не более 1000 символов" />

                            {{-- поле-ловушка для ботов: скрыто от людей и вспомогательных технологий --}}
                            <div class="hp-field" aria-hidden="true">
                                <label for="f-website">Сайт</label>
                                <input id="f-website" type="text" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div>
                                <label class="choice">
                                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))
                                           @error('consent') aria-invalid="true" aria-describedby="f-consent-error" @enderror>
                                    <span>Я согласен(на) на обработку персональных данных <span class="req" aria-hidden="true">*</span></span>
                                </label>
                                <x-error name="consent" />
                            </div>

                            <button type="submit" class="btn btn-block">Отправить заявку</button>
                            <p class="hint">Это предварительная заявка. После рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
                        </form>
                    </section>
                @endauth
            </aside>
        </div>
    </div>
@endsection
