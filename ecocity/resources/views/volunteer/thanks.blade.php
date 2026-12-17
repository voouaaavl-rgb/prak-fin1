{{-- Страница благодарности после отправки заявки волонтёра. --}}
@extends('layouts.app')

@section('title', 'Заявка принята')
@section('description', 'Заявка волонтёра EcoCity принята и передана координатору.')
@section('seo')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <section class="error-page">
        <div class="container">
            <img src="{{ asset('icons/hand-heart.svg') }}" alt="" width="96" height="96">
            <h1>Спасибо! Заявка №{{ $number }} принята</h1>
            <p class="lead">Координатор EcoCity рассмотрит её и свяжется с вами по электронной почте. А пока можно познакомиться с ближайшими мероприятиями.</p>
            <div class="btn-row">
                <a class="btn" href="{{ route('events.index') }}">Смотреть мероприятия</a>
                <a class="btn btn-outline" href="{{ route('home') }}">На главную</a>
            </div>
        </div>
    </section>
@endsection
