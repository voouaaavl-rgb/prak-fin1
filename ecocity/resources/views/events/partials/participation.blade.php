{{-- Блок участия для капитана/участника: регистрация, лист ожидания (позиция), отмена, состав снимка. --}}
@php
    $p = $participation;
    $reg = $p['registration'];
    $isCaptain = $p['membership']?->is_captain;
    $openNow = $event->isRegistrationOpenNow();
@endphp

@guest
    <p class="mb-0">Участие возможно только в составе команды. <a href="{{ route('login') }}">Войдите</a>, чтобы зарегистрировать свою команду.</p>
@else
    @if (auth()->user()->isAdmin())
        <p class="muted mb-0">Администратор управляет регистрациями в панели ниже.</p>
    @elseif (! $p['membership'])
        <p class="mb-0">Участвовать можно только в составе команды. <a href="{{ route('teams.index') }}">Найдите команду</a> или создайте свою.</p>
    @else
        <p>Ваша команда: <a href="{{ route('teams.show', $p['membership']->team) }}">{{ $p['membership']->team->name }}</a>
            ({{ $p['teamSize'] }} чел.)</p>

        @if ($reg)
            <p>
                Статус регистрации: <span class="badge badge-{{ $reg->status->badge() }}">{{ $reg->status->label() }}</span>
                @if ($reg->status === App\Enums\RegistrationStatus::Waitlisted)
                    <br>Позиция в листе ожидания: <strong>{{ $p['position'] }}</strong>
                @endif
            </p>
            @if (! $isCaptain && $reg->status === App\Enums\RegistrationStatus::Confirmed)
                <p>{{ $p['inSnapshot'] ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации (вступили после её закрытия).' }}</p>
            @endif
            @if ($isCaptain && $openNow)
                <form method="POST" action="{{ route('registrations.destroy', $reg) }}"
                      data-confirm="{{ $reg->status === App\Enums\RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания?' : 'Отменить регистрацию команды?' }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline">
                        {{ $reg->status === App\Enums\RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}
                    </button>
                </form>
            @elseif ($isCaptain && $event->status === App\Enums\EventStatus::Open)
                <p class="muted small mb-0">Период регистрации завершён — отменить участие может только администратор.</p>
            @endif
        @elseif (! $isCaptain)
            <p class="mb-0">Команда не зарегистрирована на это мероприятие. Зарегистрировать её может капитан.</p>
        @elseif ($event->status === App\Enums\EventStatus::Open && $event->registrationNotStarted())
            {{-- текст «Регистрация начнётся …» выводится выше --}}
        @elseif (! $openNow)
            <p class="mb-0">{{ __('messages.registration_closed', ['event' => $event->title]) }}</p>
        @else
            <form method="POST" action="{{ route('registrations.store', $event) }}" class="mb-1">
                @csrf
                <button type="submit" class="btn btn-block">Зарегистрировать команду</button>
            </form>
            @if (session('offer_waitlist') || $p['teamSize'] > max(0, $event->max_participants - $occupied))
                <form method="POST" action="{{ route('registrations.waitlist', $event) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-block">Встать в лист ожидания</button>
                </form>
                <p class="hint">Свободных мест: {{ max(0, $event->max_participants - $occupied) }}, в команде {{ $p['teamSize'] }} чел.</p>
            @endif
        @endif
    @endif
@endguest
