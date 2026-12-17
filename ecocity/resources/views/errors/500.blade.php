{{-- Страница ошибки 500 «Внутренняя ошибка сервера». --}}
@extends('layouts.bare')

@section('title', 'Ошибка сервера')

@section('content')
    <section class="error-page">
        <div class="container">
            <img src="/icons/recycle.svg" alt="" width="96" height="96">
            <p class="error-code" aria-hidden="true">500</p>
            <h1>Что-то пошло не так</h1>
            <p class="lead">На сервере произошла ошибка. Мы уже разбираемся. Попробуйте обновить страницу чуть позже.</p>
            <a class="btn" href="/">На главную</a>
        </div>
    </section>
@endsection
