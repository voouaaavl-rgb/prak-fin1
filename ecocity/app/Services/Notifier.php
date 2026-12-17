<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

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
