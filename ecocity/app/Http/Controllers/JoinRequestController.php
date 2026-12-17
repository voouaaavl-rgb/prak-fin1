<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teams\ApplyToTeamRequest;
use App\Http\Requests\Teams\DecideJoinRequest;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JoinRequestController extends Controller
{
    public function store(ApplyToTeamRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $service->apply($request->user(), $team, $request->validated('message'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.request_sent', ['team' => $team->name]));
    }

    public function destroy(Request $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        Gate::authorize('withdraw', $joinRequest);

        $service->withdraw($joinRequest, $request->user());

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.request_withdrawn'));
    }

    public function approve(DecideJoinRequest $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        $service->approve($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('success', __('messages.request_approved', ['user' => $joinRequest->user->name]));
    }

    public function reject(DecideJoinRequest $request, JoinRequest $joinRequest, TeamMembershipService $service): RedirectResponse
    {
        $service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.request_rejected'));
    }
}
