<?php

namespace App\Enums;

/** Формат участия в заявке волонтёра: индивидуально или в составе команды. */
enum ParticipationFormat: string
{
    case Individual = 'individual';
    case Team = 'team';

    /** Русское название формата участия. */
    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Индивидуальное участие',
            self::Team => 'Участие в составе команды',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
