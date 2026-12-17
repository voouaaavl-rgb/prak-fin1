{{-- Форма отметки присутствия участников (только для завершённого мероприятия и в течение срока). --}}
@if ($event->status === App\Enums\EventStatus::Completed)
    @php($editable = app(App\Services\AttendanceService::class)->isEditable($event))
    <section class="card" aria-labelledby="attendance-title">
        <h2 id="attendance-title" class="card-title">Присутствие участников</h2>
        @php($confirmedRegs = $admin['registrations']->where('status', App\Enums\RegistrationStatus::Confirmed))
        @if ($confirmedRegs->isEmpty())
            <p class="muted mb-0">Нет подтверждённых регистраций.</p>
        @else
            <p class="hint">
                @if ($editable)
                    Отметки можно изменять до {{ Fmt::dt($event->ends_at->copy()->addDays(config('ecocity.attendance_edit_days'))) }}.
                @else
                    Срок изменения отметок истёк — доступен только просмотр.
                @endif
            </p>
            <form method="POST" action="{{ route('events.attendance', $event) }}">
                @csrf
                @foreach ($confirmedRegs as $registration)
                    <fieldset class="attendance-group">
                        <legend>{{ $registration->team->name }}
                            <span class="muted small">({{ $registration->members->where('attended', true)->count() }} из {{ $registration->members->count() }})</span></legend>
                        @foreach ($registration->members as $member)
                            <label class="choice">
                                <input type="checkbox" name="attended[]" value="{{ $member->id }}" @checked($member->attended) @disabled(! $editable)>
                                <span>{{ $member->user->name }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                @if ($editable)
                    <button type="submit" class="btn">Сохранить отметки</button>
                @endif
            </form>
        @endif
    </section>
@endif
