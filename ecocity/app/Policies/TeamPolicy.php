<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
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

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }

    public function leave(User $user, Team $team): bool
    {
        return $user->isMemberOf($team);
    }

    public function kick(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && ($user->isAdmin() || $user->isCaptainOf($team));
    }

    public function viewHistory(User $user, Team $team): bool
    {
        return $user->isAdmin();
    }
}
