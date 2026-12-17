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

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Удаление — только черновика */
    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() && $event->status === EventStatus::Draft;
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Регистрирует команду только капитан */
    public function register(User $user, Event $event): bool
    {
        return ! $user->isAdmin() && (bool) $user->membership?->is_captain;
    }
}
