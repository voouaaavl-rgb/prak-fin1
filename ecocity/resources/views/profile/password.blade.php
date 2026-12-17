{{-- Форма смены пароля: текущий пароль, новый пароль и подтверждение. --}}
@extends('layouts.app')

@section('title', 'Смена пароля')

@section('content')
    <div class="container page">
        <div class="card form-narrow">
            <h1>Смена пароля</h1>
            @if ($forced)
                <div class="flash flash-warning" role="status">
                    <p>Вы вошли с временным паролем. Придумайте новый пароль, чтобы продолжить работу.</p>
                </div>
            @endif
            <p class="muted">После смены пароля все другие сеансы входа будут завершены.</p>

            <form method="POST" action="{{ route('profile.password.update') }}" class="form" novalidate>
                @csrf
                @method('PUT')
                <x-field name="current_password" type="password" label="Текущий пароль" required autocomplete="current-password" />
                <x-field name="password" type="password" label="Новый пароль" required autocomplete="new-password"
                         hint="Не менее 8 символов, хотя бы одна буква и одна цифра" />
                <x-field name="password_confirmation" type="password" label="Подтверждение нового пароля" required autocomplete="new-password" />
                <div class="form-actions">
                    <button type="submit" class="btn">Сменить пароль</button>
                    @unless ($forced)
                        <a href="{{ route('profile.show') }}">Отмена</a>
                    @endunless
                </div>
            </form>
        </div>
    </div>
@endsection
