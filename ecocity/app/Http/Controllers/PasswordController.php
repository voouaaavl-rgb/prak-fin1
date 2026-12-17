<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest; // ChangePasswordRequest — проверка формы смены пароля: текущий пароль и надёжность нового
use App\Services\AuthService; // AuthService — регистрация, вход с ограничением попыток, выход и смена пароля
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Смена пароля в профиле. */
class PasswordController extends Controller
{
    /** Форма смены пароля. */
    public function edit(Request $request): View
    {
        return view('profile.password', ['forced' => $request->user()->must_change_password]);
    }

    /** Меняет пароль и завершает остальные сессии пользователя. */
    public function update(ChangePasswordRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->changePassword($request->user(), $request->validated('password'), $request->session()->getId());

        return redirect()->route('profile.show')->with('success', __('messages.password_changed'));
    }
}
