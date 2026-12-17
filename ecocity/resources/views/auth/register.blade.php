{{-- Форма регистрации: имя, email, телефон, пароль с подтверждением. --}}
@extends('layouts.app')

@section('title', 'Регистрация')
@section('description', 'Регистрация на платформе EcoCity: создайте команду или вступите в существующую.')

@section('content')
    <div class="container page">
        <div class="card form-narrow">
            <h1>Регистрация</h1>
            <p class="muted">Поля, отмеченные звёздочкой (<span class="req">*</span>), обязательны.</p>

            <form method="POST" action="{{ route('register') }}" class="form" novalidate>
                @csrf
                <x-field name="name" label="Имя" required autocomplete="name" maxlength="100" />
                <x-field name="phone" type="tel" label="Номер телефона" required autocomplete="tel"
                         hint="Например: +7 (701) 123-45-67 или 87011234567" />
                <x-field name="email" type="email" label="Электронная почта" required autocomplete="email"
                         hint="name@example.com" />
                <x-field name="password" type="password" label="Пароль" required autocomplete="new-password"
                         hint="Не менее 8 символов, хотя бы одна буква и одна цифра" />
                <x-field name="password_confirmation" type="password" label="Подтверждение пароля" required autocomplete="new-password" />
                <div class="form-actions">
                    <button type="submit" class="btn">Зарегистрироваться</button>
                    <a href="{{ route('login') }}">Уже есть учётная запись? Войти</a>
                </div>
            </form>
        </div>
    </div>
@endsection
