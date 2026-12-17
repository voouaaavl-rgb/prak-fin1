<?php

namespace App\Http\Middleware;

use Closure; // Closure — анонимная функция
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Symfony\Component\HttpFoundation\Response; // Response — HTTP-ответ

/**
 * Заголовки безопасности для всех ответов.
 * CSP запрещает встроенные скрипты/стили и любые сторонние источники.
 */
class SecurityHeaders
{
    /** Добавляет к ответу заголовки безопасности (CSP, X-Frame-Options, nosniff, Referrer-Policy). */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));

        return $response;
    }
}
