<?php

namespace App\Http\Middleware;

use App\Services\VolunteerApplicationService; // VolunteerApplicationService — приём и рассмотрение заявок волонтёров
use Closure; // Closure — анонимная функция
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\RateLimiter; // RateLimiter — ограничение частоты действий (попыток входа, заявок)
use Symfony\Component\HttpFoundation\Response; // Response — HTTP-ответ

/**
 * Не более volunteer_form_rate_limit заявок в час с одного IP, иначе 429.
 * Счётчик увеличивается сервисом только при принятой заявке.
 */
class ThrottleVolunteerApplications
{
    /** Ограничивает число заявок волонтёра с одного IP-адреса. */
    public function handle(Request $request, Closure $next): Response
    {
        $key = VolunteerApplicationService::rateLimitKey((string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, (int) config('ecocity.volunteer_form_rate_limit'))) {
            abort(429);
        }

        return $next($request);
    }
}
