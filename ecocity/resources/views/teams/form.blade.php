{{-- Форма создания и редактирования команды: название и описание. --}}
@extends('layouts.app')

@section('title', $team ? 'Редактирование команды' : 'Новая команда')

@section('content')
    <div class="container page">
        <div class="card form-narrow">
            <h1>{{ $team ? 'Редактирование команды' : 'Новая команда' }}</h1>
            @unless ($team)
                <p class="muted">Создатель команды автоматически становится её капитаном.</p>
            @endunless
            <form method="POST" action="{{ $team ? route('teams.update', $team) : route('teams.store') }}" class="form" novalidate>
                @csrf
                @if ($team) @method('PUT') @endif
                <x-field name="name" label="Название" :value="$team?->name" required minlength="3" maxlength="50"
                         hint="От 3 до 50 символов, уникальное среди действующих команд" />
                <x-textarea name="description" label="Описание" :value="$team?->description" maxlength="2000" rows="6"
                            hint="До 2000 символов" />
                <div class="form-actions">
                    <button type="submit" class="btn">{{ $team ? 'Сохранить' : 'Создать команду' }}</button>
                    <a href="{{ $team ? route('teams.show', $team) : route('teams.index') }}">Отмена</a>
                </div>
            </form>
        </div>
    </div>
@endsection
