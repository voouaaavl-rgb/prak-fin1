<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->boolean('remember'),
            (string) $request->ip(),
        );
        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false))
            ->with('success', __('messages.logged_in'));
    }

    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('messages.logged_out'));
    }
}
