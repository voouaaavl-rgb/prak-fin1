<?php

namespace App\Services;

use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Models\User; // User — модель пользователя, таблица users
use App\Notifications\SystemNotification; // SystemNotification — внутреннее уведомление платформы (канал database)
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Notification; // Notification — отправка уведомлений

/**
 * Внутренние уведомления. Отправляются только после фиксации транзакции
 * (afterCommit): при откате уведомления не появляются.
 */
class Notifier
{
    /**
     * @param  User|iterable<User>|null  $users
     */
    public function send(User|iterable|null $users, string $event, string $text, ?string $url = null): void
    {
        if ($users === null) {
            return;
        }
        $recipients = $users instanceof User ? collect([$users]) : collect($users);
        $recipients = $recipients->filter()->unique('id')->values();

        if ($recipients->isEmpty()) {
            return;
        }

        DB::afterCommit(fn () => Notification::send($recipients, new SystemNotification($event, $text, $url)));
    }

    /** Отправляет уведомление всем активным администраторам. */
    public function admins(string $event, string $text, ?string $url = null): void
    {
        $this->send($this->adminUsers(), $event, $text, $url);
    }

    /** @return Collection<int, User> */
    private function adminUsers(): Collection
    {
        return User::where('role', UserRole::Admin->value)->where('is_blocked', false)->get();
    }
}
