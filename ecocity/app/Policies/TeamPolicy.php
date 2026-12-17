<?php

namespace App\Policies;

use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Auth\Access\Response; // Response — результат проверки прав (разрешено или 404/403)

/** Права на действия с командами. */
class TeamPolicy
{
    /** Список команд доступен всем вошедшим пользователям. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Расформированную команду видит только администратор */
    public function view(User $user, Team $team): Response
    {
        if ($team->isDisbanded() && ! $user->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    /** Администратор не может состоять в командах */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Название и описание редактирует только капитан своей команды */
    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    /** Блок управления: заявки, приглашения, исключение, передача капитанства */
    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    /** Подать заявку может пользователь без команды (не администратор). */
    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }

    /** Выйти может участник команды. */
    public function leave(User $user, Team $team): bool
    {
        return $user->isMemberOf($team);
    }

    /** Исключать участников может капитан. */
    public function kick(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && ($user->isAdmin() || $user->isCaptainOf($team));
    }

    /** Историю команды видят её участники и администратор. */
    public function viewHistory(User $user, Team $team): bool
    {
        return $user->isAdmin();
    }
}
