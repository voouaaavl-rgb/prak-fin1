<?php

namespace App\Models;

use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)
use Illuminate\Database\Eloquent\Relations\HasMany; // HasMany — связь «один ко многим»

/** Модель регистрации команды на мероприятие, таблица registrations. */
class Registration extends Model
{
    protected $fillable = ['event_id', 'team_id', 'team_size', 'created_by'];

    /**
     * Микросекунды сохраняются для waitlisted_at (DATETIME(6)) — порядок FIFO
     * листа ожидания; остальные столбцы MySQL округляет до секунд.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'team_size' => 'integer',
            'waitlisted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /** Мероприятие. */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** Зарегистрированная команда. */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Состав (снимок) регистрации */
    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    /** Регистрация действует (подтверждена или в листе ожидания). */
    public function isActive(): bool
    {
        return $this->status->isActive();
    }
}
