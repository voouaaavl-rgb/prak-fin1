<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller; // Controller — базовый контроллер, от которого наследуются все контроллеры приложения
use App\Http\Requests\Auth\LoginRequest; // LoginRequest — проверка формы входа
use App\Services\AuthService; // AuthService — регистрация, вход с ограничением попыток, выход и смена пароля
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Вход и выход пользователя. */
class LoginController extends Controller
{
    /** Показывает форму входа. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Проверяет email и пароль, ограничивает число попыток и выполняет вход. */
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

    /** Выход из аккаунта (только POST-запросом, с CSRF-токеном). */
    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('messages.logged_out'));
    }
}
