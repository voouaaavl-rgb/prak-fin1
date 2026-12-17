<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->register([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->normalizedPhone(),
            'password' => $request->validated('password'),
        ]);
        $request->session()->regenerate();

        // возврат на исходно запрошенный адрес (например, страницу приглашения)
        $default = Route::has('teams.index') ? route('teams.index', absolute: false) : route('home', absolute: false);

        return redirect()->intended($default)
            ->with('success', __('messages.registered'));
    }
}
