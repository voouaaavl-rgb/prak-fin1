{{-- Общий шаблон страниц ошибок: код, заголовок, текст и ссылка на главную. --}}
@extends('layouts.app')

@section('title', $heading)
@section('description', $text)

@section('content')
    <section class="error-page">
        <div class="container">
            <img src="{{ asset('icons/'.($icon ?? 'leaf').'.svg') }}" alt="" width="96" height="96">
            <p class="error-code" aria-hidden="true">{{ $code }}</p>
            <h1>{{ $heading }}</h1>
            <p class="lead">{{ $text }}</p>
            <div class="btn-row">
                <a class="btn" href="{{ route('home') }}">На главную</a>
            </div>
        </div>
    </section>
@endsection
