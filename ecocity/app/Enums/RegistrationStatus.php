<?php

namespace App\Enums;

/**
 * Статусы регистрации команды на мероприятие: подтверждена, в листе ожидания,
 * отменена капитаном, исключена администратором, отменена вместе с мероприятием и т. д.
 */
enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CancelledByTeam = 'cancelled_by_team';
    case ExcludedByAdmin = 'excluded_by_admin';
    case CancelledByEvent = 'cancelled_by_event';
    case WaitlistExpired = 'waitlist_expired';

    /** Русское название статуса регистрации. */
    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlisted => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::ExcludedByAdmin => 'Исключена администратором',
            self::CancelledByEvent => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    /** Действующая регистрация: подтверждённая или в листе ожидания. */
    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlisted], true);
    }

    /**
     * Допустимые переходы из текущего статуса.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Waitlisted => [self::Confirmed, self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent, self::WaitlistExpired],
            self::Confirmed => [self::CancelledByTeam, self::ExcludedByAdmin, self::CancelledByEvent],
            default => [],
        };
    }

    /** Разрешён ли переход регистрации в указанный статус. */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** CSS-модификатор цветной метки статуса. */
    public function badge(): string
    {
        return match ($this) {
            self::Confirmed => 'success',
            self::Waitlisted => 'warning',
            default => 'muted',
        };
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Confirmed->value, self::Waitlisted->value];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
