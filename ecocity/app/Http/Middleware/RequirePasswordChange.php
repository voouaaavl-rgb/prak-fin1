<?php

namespace App\Http\Middleware;

use Closure; // Closure — анонимная функция
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Symfony\Component\HttpFoundation\Response; // Response — HTTP-ответ

/**
 * Пользователь с временным паролем (из заявки волонтёра) до смены пароля
 * может открыть только страницу смены пароля и выйти.
 */
class RequirePasswordChange
{
    /** Пока пользователь не сменил временный пароль, перенаправляет его на страницу смены пароля. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password
            && ! $request->routeIs('profile.password.edit', 'profile.password.update', 'logout')) {
            return redirect()->route('profile.password.edit')->with('warning', __('messages.password_change_required'));
        }

        return $next($request);
    }
}
