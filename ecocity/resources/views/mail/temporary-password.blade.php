{{-- Письмо с временным паролем после одобрения заявки волонтёра. --}}
@extends('mail.layout')

@section('body')
    <p>Здравствуйте, {{ $user->name }}!</p>
    <p>Ваша заявка волонтёра одобрена, для вас создана учётная запись на платформе EcoCity.</p>
    <p><strong>Логин:</strong> {{ $user->email }}<br>
       <strong>Временный пароль:</strong> {{ $temporaryPassword }}</p>
    <p>При первом входе система попросит сменить временный пароль.</p>
    <p><a href="{{ route('login') }}" style="color:#1f7a4a;">Войти в EcoCity</a></p>
@endsection
