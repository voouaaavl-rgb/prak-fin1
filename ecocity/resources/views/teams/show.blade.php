{{-- Страница команды: участники, заявки, приглашения, передача капитанства, регистрации, история. --}}
@extends('layouts.app')

@section('title', 'Команда «'.$team->name.'»')

@section('content')
    <div class="container page">
        <nav class="breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('teams.index') }}">Команды</a> / <span>{{ $team->name }}</span>
        </nav>

        <div class="page-head">
            <div>
                <h1>{{ $team->name }}</h1>
                <p class="muted mb-0">
                    Капитан: <strong>{{ $captain?->user->name ?? '—' }}</strong> ·
                    {{ $team->members->count() }} из {{ $maxSize }} {{ Fmt::plural($maxSize, 'участника', 'участников', 'участников') }}
                    @if ($team->isDisbanded())
                        · <span class="badge badge-muted">Расформирована {{ Fmt::dt($team->disbanded_at) }}</span>
                    @endif
                </p>
            </div>
            <div class="btn-row">
                @can('update', $team)
                    <a class="btn btn-outline" href="{{ route('teams.edit', $team) }}">Редактировать</a>
                @endcan
                @if ($isMember)
                    <form method="POST" action="{{ route('teams.leave', $team) }}" class="inline-form"
                          data-confirm="Покинуть команду «{{ $team->name }}»?">
                        @csrf
                        <button type="submit" class="btn btn-outline">Покинуть команду</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="layout-aside">
            <div class="stack">
                @if ($team->description)
                    <section class="card" aria-labelledby="desc-title">
                        <h2 id="desc-title" class="card-title">О команде</h2>
                        <p class="pre-line mb-0">{{ $team->description }}</p>
                    </section>
                @endif

                <section class="card" aria-labelledby="members-title">
                    <h2 id="members-title" class="card-title">Участники</h2>
                    @if ($team->members->isEmpty())
                        <p class="muted">В команде нет участников.</p>
                    @else
                        <ul class="list-plain list-rows">
                            @foreach ($team->members as $member)
                                <li>
                                    <span class="kv">
                                        <span class="avatar" aria-hidden="true">{{ Fmt::initials($member->user->name) }}</span>
                                        <span>
                                            <strong>{{ $member->user->name }}</strong>
                                            @if ($member->is_captain) <span class="badge badge-captain">Капитан</span> @endif
                                            <br><span class="muted small">в команде с {{ Fmt::date($member->joined_at) }}</span>
                                        </span>
                                    </span>
                                    @if (! $member->is_captain && auth()->user()->can('kick', $team))
                                        <form method="POST" action="{{ route('teams.members.destroy', [$team, $member]) }}" class="inline-form"
                                              data-confirm="Исключить {{ $member->user->name }} из команды?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline">Исключить<span class="visually-hidden"> {{ $member->user->name }}</span></button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="card" aria-labelledby="regs-title">
                    <h2 id="regs-title" class="card-title">Регистрации на мероприятия</h2>
                    @if ($registrations->isEmpty())
                        <p class="muted mb-0">Команда пока не зарегистрирована ни на одно мероприятие.</p>
                    @else
                        <ul class="list-plain list-rows">
                            @foreach ($registrations as $registration)
                                <li>
                                    <span>
                                        <a href="{{ route('events.show', $registration->event) }}">{{ $registration->event->title }}</a>
                                        <span class="muted small">· {{ Fmt::dt($registration->event->starts_at) }} · {{ $registration->status === App\Enums\RegistrationStatus::Confirmed ? $registration->members_count : $registration->team_size }} чел.</span>
                                    </span>
                                    <span class="badge badge-{{ $registration->status->badge() }}">{{ $registration->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @if ($isAdmin)
                    <section class="card" aria-labelledby="history-title">
                        <h2 id="history-title" class="card-title">История членства</h2>
                        <div class="table-wrap" tabindex="0" role="region" aria-label="История членства">
                            <table class="table">
                                <thead>
                                <tr><th scope="col">Участник</th><th scope="col">Вступил</th><th scope="col">Вышел</th><th scope="col">Причина</th></tr>
                                </thead>
                                <tbody>
                                @foreach ($history as $row)
                                    <tr>
                                        <td>{{ $row->user->name }} @if ($row->is_captain)<span class="badge badge-captain">Капитан</span>@endif</td>
                                        <td class="nowrap">{{ Fmt::dt($row->joined_at) }}</td>
                                        <td class="nowrap">{{ $row->left_at ? Fmt::dt($row->left_at) : '—' }}</td>
                                        <td>{{ $row->end_reason?->label() ?? 'Состоит в команде' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>

            <aside class="stack">
                {{-- Пользователь без команды: заявка --}}
                @if (! $isAdmin && ! auth()->user()->membership && ! $team->isDisbanded())
                    <section class="card" aria-labelledby="join-title">
                        <h2 id="join-title" class="card-title">Вступить в команду</h2>
                        @if ($myRequest)
                            <p>Ваша заявка от {{ Fmt::dt($myRequest->created_at) }} <span class="badge badge-warning">на рассмотрении</span></p>
                            <form method="POST" action="{{ route('join-requests.destroy', $myRequest) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline">Отозвать заявку</button>
                            </form>
                        @elseif ($cooldownUntil)
                            <p>{{ __('messages.reapply_cooldown', ['team' => $team->name, 'datetime' => $cooldownUntil]) }}</p>
                        @elseif ($team->members->count() >= $maxSize)
                            <p>{{ __('messages.team_full', ['team' => $team->name, 'max' => $maxSize]) }}</p>
                        @else
                            <form method="POST" action="{{ route('join-requests.store', $team) }}" class="form" novalidate>
                                @csrf
                                <x-textarea name="message" label="Сообщение капитану" rows="3" maxlength="500" hint="Необязательно" />
                                <button type="submit" class="btn">Подать заявку</button>
                            </form>
                        @endif
                    </section>
                @endif

                @if ($canManage)
                    <section class="card" aria-labelledby="requests-title">
                        <h2 id="requests-title" class="card-title">Заявки на вступление</h2>
                        @forelse ($pendingRequests as $request)
                            <div class="stack mb-1">
                                <p class="mb-0"><strong>{{ $request->user->name }}</strong>
                                    <span class="muted small">· {{ Fmt::dt($request->created_at) }}</span></p>
                                @if ($request->message)
                                    <p class="pre-line small mb-0">{{ $request->message }}</p>
                                @endif
                                <form method="POST" action="{{ route('join-requests.approve', $request) }}" class="form">
                                    @csrf
                                    <div class="field">
                                        <label for="comment-{{ $request->id }}">Комментарий (необязательно)</label>
                                        <input id="comment-{{ $request->id }}" type="text" name="comment" maxlength="500">
                                    </div>
                                    <div class="btn-row">
                                        <button type="submit" class="btn btn-sm">Одобрить</button>
                                        <button type="submit" class="btn btn-sm btn-outline" formaction="{{ route('join-requests.reject', $request) }}">Отклонить</button>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <p class="muted mb-0">Новых заявок нет.</p>
                        @endforelse
                    </section>

                    <section class="card" aria-labelledby="invites-title">
                        <h2 id="invites-title" class="card-title">Приглашения</h2>
                        @if ($newInviteUrl)
                            <div class="flash flash-info" role="status">
                                <p>Ссылка-приглашение (показывается один раз):</p>
                                <p><code>{{ $newInviteUrl }}</code></p>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('invites.store', $team) }}" class="mb-1">
                            @csrf
                            <button type="submit" class="btn btn-sm">Создать ссылку-приглашение</button>
                        </form>
                        <p class="hint">Срок действия — {{ config('ecocity.invite_ttl_hours') }} ч, до {{ config('ecocity.invite_max_uses') }} использований.</p>
                        @if ($invites->isNotEmpty())
                            <ul class="list-plain list-rows">
                                @foreach ($invites as $invite)
                                    <li>
                                        <span class="small">
                                            Создано {{ Fmt::dt($invite->created_at) }}<br>
                                            До {{ Fmt::dt($invite->expires_at) }} · {{ $invite->uses }} из {{ $invite->max_uses }}<br>
                                            <span class="badge badge-{{ $invite->isUsable() ? 'success' : 'muted' }}">{{ $invite->statusLabel() }}</span>
                                        </span>
                                        @if ($invite->isUsable())
                                            <form method="POST" action="{{ route('invites.destroy', $invite) }}" class="inline-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline">Отозвать</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    @php($others = $team->members->where('is_captain', false))
                    @if ($others->isNotEmpty())
                        <section class="card" aria-labelledby="captain-title">
                            <h2 id="captain-title" class="card-title">Передать права капитана</h2>
                            <form method="POST" action="{{ route('teams.captain', $team) }}" class="form" novalidate>
                                @csrf
                                <x-select name="user_id" label="Новый капитан" :options="$others->mapWithKeys(fn ($m) => [$m->user_id => $m->user->name])" placeholder="Выберите участника" required />
                                <x-field name="password" type="password" label="Ваш текущий пароль" required autocomplete="current-password" />
                                <button type="submit" class="btn btn-sm">Передать права</button>
                            </form>
                        </section>
                    @endif
                @endif
            </aside>
        </div>
    </div>
@endsection
