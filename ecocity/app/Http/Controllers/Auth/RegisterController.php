<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller; // Controller — базовый контроллер, от которого наследуются все контроллеры приложения
use App\Http\Requests\Auth\RegisterRequest; // RegisterRequest — проверка формы регистрации
use App\Services\AuthService; // AuthService — регистрация, вход с ограничением попыток, выход и смена пароля
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Support\Facades\Route; // Route — фасад для объявления маршрутов
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Регистрация нового пользователя на сайте. */
class RegisterController extends Controller
{
    /** Показывает форму регистрации. */
    public function create(): View
    {
        return view('auth.register');
    }

    /** Создаёт пользователя, выполняет вход и возвращает на страницу, с которой пришёл пользователь. */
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
