<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(ChangePasswordRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->changePassword($request->user(), $request->validated('password'), $request->session()->getId());

        return redirect()->route('profile.show')->with('success', __('messages.password_changed'));
    }
}
