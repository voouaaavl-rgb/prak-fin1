<?php

namespace App\Policies;

use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\User; // User — модель пользователя, таблица users

/** Права на действия с заявками на вступление. */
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
