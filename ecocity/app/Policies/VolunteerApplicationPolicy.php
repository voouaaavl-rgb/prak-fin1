<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VolunteerApplication;

/**
 * Заявки волонтёров рассматривает только администратор.
 */
class VolunteerApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VolunteerApplication $application): bool
    {
        return $user->isAdmin();
    }

    public function review(User $user, VolunteerApplication $application): bool
    {
        return $user->isAdmin();
    }
}
