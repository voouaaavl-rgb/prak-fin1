<?php

namespace App\Enums;

/**
 * Статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено.
 * Значение (value) хранится в столбце events.status.
 */
enum EventStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Русское название статуса для вывода на странице. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Черновик',
            self::Open => 'Регистрация открыта',
            self::Closed => 'Регистрация закрыта',
            self::Completed => 'Завершено',
            self::Cancelled => 'Отменено',
        };
    }

    /**
     * Статусы, в которые можно перейти из текущего (без учёта условий по времени).
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::Draft, self::Closed, self::Cancelled],
            self::Closed => [self::Open, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    /** Разрешён ли переход из текущего статуса в указанный (схема переходов из задания). */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Мероприятие видно не только администратору. */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    /** Итоговый статус: изменения регистраций больше невозможны. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /** CSS-модификатор для бейджа статуса. */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'muted',
            self::Open => 'success',
            self::Closed => 'warning',
            self::Completed => 'info',
            self::Cancelled => 'danger',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
