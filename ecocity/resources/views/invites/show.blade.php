{{-- Страница приглашения в команду: кнопка «Вступить» или подсказка войти/зарегистрироваться. --}}
@extends('layouts.app')

@section('title', 'Приглашение в команду «'.$team->name.'»')
@section('seo')
    <meta name="robots" content="noindex">
@endsection

@section('content')
    <div class="container page">
        <div class="card form-narrow">
            <p class="badge">Приглашение</p>
            <h1>Команда «{{ $team->name }}»</h1>
            @if ($team->description)
                <p class="pre-line">{{ $team->description }}</p>
            @endif
            <dl class="dl">
                <dt>Капитан</dt><dd>{{ $team->captainMembership?->user->name ?? '—' }}</dd>
                <dt>Участников</dt><dd>{{ $team->members_count }} из {{ config('ecocity.max_team_size') }}</dd>
            </dl>

            <hr class="divider">

            @guest
                <p>Чтобы вступить в команду, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
                <div class="btn-row">
                    <a class="btn" href="{{ route('login') }}">Войти</a>
                    <a class="btn btn-outline" href="{{ route('register') }}">Зарегистрироваться</a>
                </div>
            @else
                @if ($membership)
                    <div class="flash flash-warning" role="status">
                        <p>{{ __('messages.already_in_team', ['team' => $membership->team->name]) }}</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('invites.accept', $token) }}">
                        @csrf
                        <button type="submit" class="btn">Вступить в команду</button>
                    </form>
                @endif
            @endguest
        </div>
    </div>
@endsection
