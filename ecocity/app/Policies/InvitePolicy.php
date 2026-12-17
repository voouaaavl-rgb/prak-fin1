<?php

namespace App\Policies;

use App\Models\Invite;
use App\Models\User;

class InvitePolicy
{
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
