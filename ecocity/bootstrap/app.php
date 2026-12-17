<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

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
