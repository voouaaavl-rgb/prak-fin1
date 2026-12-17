<?php

namespace App\Enums;

/** Статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана, аннулирована. */
enum JoinRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Annulled = 'annulled';

    /** Русское название статуса заявки. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На рассмотрении',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
            self::Withdrawn => 'Отозвана',
            self::Annulled => 'Аннулирована',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending
            ? [self::Approved, self::Rejected, self::Withdrawn, self::Annulled]
            : [];
    }

    /** Можно ли перевести заявку в указанный статус (рассмотреть можно только заявку «на рассмотрении»). */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** CSS-модификатор цветной метки статуса на странице. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            default => 'muted',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
