<?php

namespace App\View\Composers;

use App\Enums\VolunteerApplicationStatus; // VolunteerApplicationStatus — статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена
use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications
use Illuminate\Support\Facades\Route; // Route — фасад для объявления маршрутов
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/**
 * Навигация шапки в зависимости от роли и выделение текущего раздела.
 */
class NavigationComposer
{
    /** Передаёт в меню данные: число непрочитанных уведомлений, заявок и команду пользователя. */
    public function compose(View $view): void
    {
        $user = auth()->user();
        $items = [];

        $add = function (string $label, string $route, array $patterns, ?int $counter = null, array $params = [], ?bool $active = null) use (&$items) {
            if (! Route::has($route)) {
                return;
            }
            $items[] = [
                'label' => $label,
                'url' => route($route, $params),
                'active' => $active ?? request()->routeIs(...$patterns),
                'counter' => $counter,
            ];
        };

        $add('Главная', 'home', ['home']);
        $add('О компании', 'about', ['about']);
        $add('Мероприятия', 'events.index', ['events.*']);

        if ($user === null) {
            $add('Как стать волонтёром', 'volunteer', ['volunteer', 'volunteer.*']);
            $add('Вход', 'login', ['login']);
            $add('Регистрация', 'register', ['register']);
        } else {
            $myTeamId = $user->isAdmin() ? null : $user->membership?->team_id;
            $routeTeam = request()->route('team');
            $routeTeamId = is_object($routeTeam) ? $routeTeam->id : (is_numeric($routeTeam) ? (int) $routeTeam : null);
            $onMyTeam = $myTeamId !== null && $routeTeamId === $myTeamId && request()->routeIs('teams.*');

            $add('Команды', 'teams.index', ['teams.*'], active: request()->routeIs('teams.*') && ! $onMyTeam);
            if ($myTeamId !== null) {
                $add('Моя команда', 'teams.show', [], params: ['team' => $myTeamId], active: $onMyTeam);
            }

            if ($user->isAdmin()) {
                $add('Пользователи', 'users.index', ['users.*']);
                $pending = VolunteerApplication::where('status', VolunteerApplicationStatus::Pending->value)->count();
                $add('Заявки волонтёров', 'applications.index', ['applications.*'], $pending);
                $add('Отчёты', 'reports.index', ['reports.*']);
                $add('Журнал', 'audit.index', ['audit.*']);
            }

            $add('Уведомления', 'notifications.index', ['notifications.*'], $user->unreadNotifications()->count());
            $add('Профиль', 'profile.show', ['profile.*']);
        }

        $view->with('navItems', $items);
    }
}
