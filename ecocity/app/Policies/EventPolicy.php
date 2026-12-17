<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    /** Черновик видит только администратор, для остальных — 404 */
    public function view(?User $user, Event $event): Response
    {
        if ($event->status === EventStatus::Draft && ! $user?->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
