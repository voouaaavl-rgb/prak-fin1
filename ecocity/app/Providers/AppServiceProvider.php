<?php

namespace App\Providers;

use App\Models\User; // User — модель пользователя, таблица users
use App\View\Composers\NavigationComposer; // NavigationComposer — навигация шапки в зависимости от роли и выделение текущего раздела
use Illuminate\Pagination\Paginator; // Paginator — настройка шаблона пагинации
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\Support\Facades\View; // View — фасад шаблонов (подключение composer для меню)
use Illuminate\Support\ServiceProvider; // ServiceProvider — базовый класс поставщика сервисов

/** Настройка приложения при запуске: политики, лимиты запросов, шаблоны, часовой пояс БД. */
class AppServiceProvider extends ServiceProvider
{
    /** Регистрация сервисов в контейнере. */
    public function register(): void
    {
        //
    }

    /** Действия при загрузке приложения. */
    public function boot(): void
    {
        // Навигация шапки зависит от роли пользователя
        View::composer('partials.header', NavigationComposer::class);

        Paginator::defaultView('partials.pagination');

        // Администратор системы
        Gate::define('admin', fn (User $user) => $user->isAdmin());
    }
}
