<?php

namespace App\Http\Controllers;

use App\Models\Invite; // Invite — модель ссылки-приглашения в команду, таблица invites
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Services\InviteService; // InviteService — приглашения в команду
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Ссылки-приглашения в команду: создание, отзыв, просмотр и принятие. */
class InviteController extends Controller
{
    /** Создаёт ссылку-приглашение (капитан); ссылка показывается один раз. */
    public function store(Request $request, Team $team, InviteService $service): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $result = $service->create($team, $request->user());

        // полная ссылка показывается только один раз
        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.invite_created'))
            ->with('invite_url', route('invites.show', $result['token']));
    }

    /** Отзывает приглашение. */
    public function destroy(Request $request, Invite $invite, InviteService $service): RedirectResponse
    {
        Gate::authorize('revoke', $invite);

        $service->revoke($invite, $request->user());

        return redirect()->route('teams.show', $invite->team_id)->with('success', __('messages.invite_revoked'));
    }

    /** Страница приглашения; гость сначала входит или регистрируется и возвращается сюда. */
    public function show(Request $request, string $token, InviteService $service): View
    {
        $user = $request->user();
        if ($user !== null) {
            Gate::authorize('accept', Invite::class);
        }

        $invite = $service->findUsable($token);
        abort_if($invite === null, 404, __('messages.invite_invalid'));

        if ($user === null) {
            // после входа или регистрации пользователь вернётся сюда
            $request->session()->put('url.intended', $request->url());
        }

        $team = $invite->team->loadCount('members')->load('captainMembership.user');

        return view('invites.show', ['team' => $team, 'token' => $token, 'membership' => $user?->membership]);
    }

    /** Принимает приглашение и добавляет пользователя в команду. */
    public function accept(Request $request, string $token, InviteService $service): RedirectResponse
    {
        Gate::authorize('accept', Invite::class);

        abort_if($service->findUsable($token) === null, 404, __('messages.invite_invalid'));
        $team = $service->accept($token, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.invite_joined', ['team' => $team->name]));
    }
}
