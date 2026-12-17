<?php

namespace App\Providers;

use App\Models\User;
use App\View\Composers\NavigationComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Навигация шапки зависит от роли пользователя
        View::composer('partials.header', NavigationComposer::class);

        Paginator::defaultView('partials.pagination');

        // Администратор системы
        Gate::define('admin', fn (User $user) => $user->isAdmin());
    }
}
