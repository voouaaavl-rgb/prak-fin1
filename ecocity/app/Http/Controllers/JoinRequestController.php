<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teams\ApplyToTeamRequest; // ApplyToTeamRequest — проверка заявки на вступление (необязательный комментарий)
use App\Http\Requests\Teams\DecideJoinRequest; // DecideJoinRequest — проверка решения капитана по заявке (необязательный комментарий)
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Services\TeamMembershipService; // TeamMembershipService — бизнес-логика команд: создание, заявки, вступление, выход, исключение, передача капитанства…
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)

/** Заявки на вступление в команду. */
class JoinRequestController extends Controller
{
    /** Подаёт заявку в команду. */
    public function store(ApplyToTeamRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $service->apply($request->user(), $team, $request->validated('message'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.request_sent', ['team' => $team->name]));
    }

    /** Отзывает свою заявку. */
    public function destroy(Request $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        Gate::authorize('withdraw', $joinRequest);

        $service->withdraw($joinRequest, $request->user());

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.request_withdrawn'));
    }

    /** Капитан одобряет заявку — пользователь становится участником команды. */
    public function approve(DecideJoinRequest $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        $service->approve($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('success', __('messages.request_approved', ['user' => $joinRequest->user->name]));
    }

    /** Капитан отклоняет заявку. */
    public function reject(DecideJoinRequest $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        $service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.request_rejected'));
    }
}
