<?php

namespace App\Enums;

/** Роль пользователя: администратор или обычный пользователь (волонтёр). */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    /** Русское название роли. */
    public function label(): string
    {
        return match ($this) {
            self::User => 'Пользователь',
            self::Admin => 'Администратор',
        };
    }
}
