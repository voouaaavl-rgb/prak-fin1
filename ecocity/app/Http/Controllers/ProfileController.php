<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, ProfileService $profiles): View
    {
        $user = $request->user()->load('membership.team');

        return view('profile.show', [
            'user' => $user,
            'membership' => $user->membership,
            'events' => $profiles->myEvents($user),
            'preferences' => $profiles->volunteerPreferences($user),
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->update($request->user(), $request->validated());

        return redirect()->route('profile.show')->with('success', __('messages.profile_updated'));
    }
}
