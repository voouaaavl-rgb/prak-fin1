<?php

namespace App\Policies;

use App\Models\Invite; // Invite — модель ссылки-приглашения в команду, таблица invites
use App\Models\User; // User — модель пользователя, таблица users

/** Права на действия с приглашениями. */
class InvitePolicy
{
    /** Отозвать приглашение может капитан команды. */
    public function revoke(User $user, Invite $invite): bool
    {
        return $user->isCaptainOf($invite->team);
    }

    /** Вступление по приглашению; администратору — 403 */
    public function accept(User $user): bool
    {
        return ! $user->isAdmin();
    }
}
