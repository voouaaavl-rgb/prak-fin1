<?php

namespace App\Enums;

enum MembershipEndReason: string
{
    case Left = 'left';
    case KickedByCaptain = 'kicked_by_captain';
    case KickedByAdmin = 'kicked_by_admin';
    case Blocked = 'blocked';
    case TeamDisbanded = 'team_disbanded';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Вышел сам',
            self::KickedByCaptain => 'Исключён капитаном',
            self::KickedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::TeamDisbanded => 'Команда расформирована',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
