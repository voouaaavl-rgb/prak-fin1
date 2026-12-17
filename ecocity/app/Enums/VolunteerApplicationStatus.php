<?php

namespace App\Enums;

/** Статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена. */
enum VolunteerApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** Русское название статуса заявки волонтёра. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На рассмотрении',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending ? [self::Approved, self::Rejected] : [];
    }

    /** Можно ли перевести заявку в указанный статус (повторное рассмотрение запрещено). */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** CSS-модификатор цветной метки статуса. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
