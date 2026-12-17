{{-- Панель администратора: смена статуса, все регистрации, исключение команды, присутствие, история статусов. --}}
@if ($admin)
    <section class="card" aria-labelledby="status-title">
        <h2 id="status-title" class="card-title">Смена статуса</h2>
        @if (empty($admin['transitions']))
            <p class="muted mb-0">Из статуса «{{ $event->status->label() }}» сейчас нет доступных переходов.</p>
        @else
            <form method="POST" action="{{ route('events.status', $event) }}" class="form" novalidate>
                @csrf
                <x-select name="status" label="Новый статус" required placeholder="Выберите статус"
                          :options="collect($admin['transitions'])->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
                <x-textarea name="comment" label="Комментарий" rows="2" maxlength="1000"
                            hint="Для статуса «Отменено» — причина, не менее 10 символов" />
                <button type="submit" class="btn">Изменить статус</button>
            </form>
        @endif
    </section>

    <section class="card" aria-labelledby="all-regs-title">
        <h2 id="all-regs-title" class="card-title">Все регистрации</h2>
        @if ($admin['registrations']->isEmpty())
            <p class="muted mb-0">Регистраций нет.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Регистрации команд">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">Команда</th>
                        <th scope="col">Статус</th>
                        <th scope="col">Чел.</th>
                        <th scope="col">Состав регистрации</th>
                        <th scope="col">Даты</th>
                        @include('events.partials.exclude-head')
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($admin['registrations'] as $registration)
                        <tr>
                            <td>{{ $registration->team->name }}</td>
                            <td>
                                <span class="badge badge-{{ $registration->status->badge() }}">{{ $registration->status->label() }}</span>
                                @if ($registration->end_reason)<br><span class="small muted">{{ $registration->end_reason }}</span>@endif
                            </td>
                            <td>{{ $registration->status === App\Enums\RegistrationStatus::Confirmed ? $registration->members->count() : $registration->team_size }}</td>
                            <td class="small">
                                {{ $registration->members->pluck('user.name')->join(', ') ?: '—' }}
                            </td>
                            <td class="small nowrap">
                                Создана {{ Fmt::dt($registration->created_at) }}
                                @if ($registration->waitlisted_at)<br>В очереди с {{ Fmt::dt($registration->waitlisted_at) }}@endif
                                @if ($registration->confirmed_at)<br>Подтверждена {{ Fmt::dt($registration->confirmed_at) }}@endif
                                @if ($registration->ended_at)<br>Завершена {{ Fmt::dt($registration->ended_at) }}@endif
                            </td>
                            @include('events.partials.exclude-form')
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @error('reason')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
        @endif
    </section>

    @include('events.partials.attendance')

    <section class="card" aria-labelledby="history-title">
        <h2 id="history-title" class="card-title">История статусов</h2>
        <div class="table-wrap" tabindex="0" role="region" aria-label="История статусов">
            <table class="table">
                <thead>
                <tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Переход</th><th scope="col">Комментарий</th></tr>
                </thead>
                <tbody>
                @foreach ($admin['history'] as $row)
                    <tr>
                        <td class="nowrap">{{ Fmt::dt($row->created_at) }}</td>
                        <td>{{ $row->user?->name ?? 'Система' }}</td>
                        <td>
                            {{ $row->from_status?->label() ?? 'Создано' }} → {{ $row->to_status->label() }}
                        </td>
                        <td>{{ $row->comment ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
