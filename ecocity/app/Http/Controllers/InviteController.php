<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\Team;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InviteController extends Controller
{
    public function store(Request $request, Team $team, InviteService $service): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $result = $service->create($team, $request->user());

        // полная ссылка показывается только один раз
        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.invite_created'))
            ->with('invite_url', route('invites.show', $result['token']));
    }

    public function destroy(Request $request, Invite $invite, InviteService $service): RedirectResponse
    {
        Gate::authorize('revoke', $invite);

        $service->revoke($invite, $request->user());

        return redirect()->route('teams.show', $invite->team_id)->with('success', __('messages.invite_revoked'));
    }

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

    public function accept(Request $request, string $token, InviteService $service): RedirectResponse
    {
        Gate::authorize('accept', Invite::class);

        abort_if($service->findUsable($token) === null, 404, __('messages.invite_invalid'));
        $team = $service->accept($token, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.invite_joined', ['team' => $team->name]));
    }
}
