<?php

namespace App\Http\Middleware;

use Closure; // Closure — анонимная функция
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Auth; // Auth — вход, выход и текущий пользователь
use Symfony\Component\HttpFoundation\Response; // Response — HTTP-ответ

/**
 * Пользователь, заблокированный во время активной сессии,
 * принудительно выходит из системы при следующем запросе.
 */
class EnsureUserIsActive
{
    /** Если пользователь заблокирован во время сессии — выходит из аккаунта и показывает сообщение. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('messages.blocked_logged_out'));
        }

        return $next($request);
    }
}
