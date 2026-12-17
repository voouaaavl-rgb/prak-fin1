<?php

namespace App\Policies;

use App\Models\JoinRequest;
use App\Models\User;

class JoinRequestPolicy
{
    /** Отозвать можно только свою заявку */
    public function withdraw(User $user, JoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    /** Одобряет и отклоняет капитан команды */
    public function decide(User $user, JoinRequest $request): bool
    {
        return $user->isCaptainOf($request->team);
    }
}
