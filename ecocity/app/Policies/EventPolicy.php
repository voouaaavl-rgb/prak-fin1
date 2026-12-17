<?php

namespace App\Policies;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Auth\Access\Response; // Response — результат проверки прав (разрешено или 404/403)

/** Права на действия с мероприятиями. */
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

    /** Создавать мероприятия может только администратор. */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Редактировать мероприятия может только администратор. */
    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Удаление — только черновика */
    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() && $event->status === EventStatus::Draft;
    }

    /** Менять статус может только администратор. */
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
