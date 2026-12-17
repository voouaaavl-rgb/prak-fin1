{{-- Форма исключения команды с мероприятия с обязательной причиной. --}}
<td>
    @if ($registration->isActive() && ! $event->status->isFinal())
        <details class="row-action">
            <summary class="btn btn-sm btn-outline">Исключить<span class="visually-hidden"> команду {{ $registration->team->name }}</span></summary>
            <form method="POST" action="{{ route('registrations.exclude', $registration) }}" class="form">
                @csrf
                <div class="field">
                    <label for="exclude-{{ $registration->id }}">Причина исключения</label>
                    <input id="exclude-{{ $registration->id }}" type="text" name="reason" required minlength="5" maxlength="1000">
                </div>
                <button type="submit" class="btn btn-sm btn-danger">Исключить команду</button>
            </form>
        </details>
    @endif
</td>
