<?php

namespace App\Enums;

enum ParticipationFormat: string
{
    case Individual = 'individual';
    case Team = 'team';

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
