<?php

use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Http\Middleware\EnsureUserIsActive; // EnsureUserIsActive — пользователь, заблокированный во время активной сессии, принудительно выходит из системы при…
use App\Http\Middleware\RequirePasswordChange; // RequirePasswordChange — пользователь с временным паролем (из заявки волонтёра) до смены пароля может открыть только…
use App\Http\Middleware\SecurityHeaders; // SecurityHeaders — заголовки безопасности для всех ответов
use Illuminate\Foundation\Application; // Application — само приложение Laravel
use Illuminate\Foundation\Configuration\Exceptions; // Exceptions — настройка обработки исключений
use Illuminate\Foundation\Configuration\Middleware; // Middleware — настройка посредников (middleware)
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Session\Middleware\AuthenticateSession; // AuthenticateSession — завершает сессию, если пароль сменили на другом устройстве

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // заголовки безопасности для всех ответов, включая страницы ошибок
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            // завершает «чужие» сессии после смены пароля
            AuthenticateSession::class,
            // заблокированный пользователь выходит при следующем запросе
            EnsureUserIsActive::class,
            // временный пароль нужно сменить до начала работы
            RequirePasswordChange::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // нарушение бизнес-правила: операция не выполнена, показываем причину
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                ->with($e->level(), $e->getMessage());
        });
    })->create();
