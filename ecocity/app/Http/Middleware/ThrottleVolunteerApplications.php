<?php

namespace App\Http\Middleware;

use App\Services\VolunteerApplicationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Не более volunteer_form_rate_limit заявок в час с одного IP, иначе 429.
 * Счётчик увеличивается сервисом только при принятой заявке.
 */
class ThrottleVolunteerApplications
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = VolunteerApplicationService::rateLimitKey((string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, (int) config('ecocity.volunteer_form_rate_limit'))) {
            abort(429);
        }

        return $next($request);
    }
}
