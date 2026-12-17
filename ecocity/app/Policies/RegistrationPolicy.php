<?php

namespace App\Policies;

use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\User; // User — модель пользователя, таблица users

/** Права на действия с регистрациями. */
class RegistrationPolicy
{
    /** Отменить регистрацию может капитан команды */
    public function cancel(User $user, Registration $registration): bool
    {
        return $user->isCaptainOf($registration->team);
    }

    /** Исключить команду может только администратор. */
    public function exclude(User $user, Registration $registration): bool
    {
        return $user->isAdmin();
    }
}
