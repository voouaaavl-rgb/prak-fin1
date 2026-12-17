<?php

namespace App\Policies;

use App\Models\User; // User — модель пользователя, таблица users
use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications

/**
 * Заявки волонтёров рассматривает только администратор.
 */
class VolunteerApplicationPolicy
{
    /** Список заявок видит только администратор. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Заявку видит только администратор. */
    public function view(User $user, VolunteerApplication $application): bool
    {
        return $user->isAdmin();
    }

    /** Рассматривать заявки может только администратор. */
    public function review(User $user, VolunteerApplication $application): bool
    {
        return $user->isAdmin();
    }
}
