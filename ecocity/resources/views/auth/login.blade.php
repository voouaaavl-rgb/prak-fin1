{{-- Форма входа: email, пароль, «Запомнить меня». Ошибки показываются под полями. --}}
@extends('layouts.app')

@section('title', 'Вход')
@section('description', 'Вход в личный кабинет EcoCity: команды, мероприятия и уведомления.')

@section('content')
    <div class="container page">
        <div class="card form-narrow">
            <h1>Вход</h1>
            <p class="muted">Войдите, чтобы управлять командой и регистрироваться на мероприятия.</p>

            <form method="POST" action="{{ route('login') }}" class="form" novalidate>
                @csrf
                <x-field name="email" type="email" label="Электронная почта" required autocomplete="email" autofocus />
                <x-field name="password" type="password" label="Пароль" required autocomplete="current-password" />
                <label class="choice">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Запомнить меня</span>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn">Войти</button>
                    <a href="{{ route('register') }}">Нет учётной записи? Зарегистрироваться</a>
                </div>
            </form>
        </div>
    </div>
@endsection
