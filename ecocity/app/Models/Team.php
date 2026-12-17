<?php

namespace App\Models;

use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use Illuminate\Database\Eloquent\Builder; // Builder — построитель запросов Eloquent
use Illuminate\Database\Eloquent\Factories\HasFactory; // HasFactory — подключает фабрику тестовых данных к модели
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\HasMany; // HasMany — связь «один ко многим»
use Illuminate\Database\Eloquent\Relations\HasOne; // HasOne — связь «один к одному»

/** Модель команды волонтёров, таблица teams. */
class Team extends Model
{
    use HasFactory; // трейты: HasFactory — фабрика тестовых данных

    protected $fillable = ['name', 'description'];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'disbanded_at' => 'datetime',
        ];
    }

    /** Схлопывание повторяющихся пробелов в названии */
    public static function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    /** Ключ сравнения названий (как в генерируемом столбце active_name_key) */
    public static function nameKey(string $name): string
    {
        return mb_strtolower(self::normalizeName($name));
    }

    /** Только нерасформированные команды. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('disbanded_at');
    }

    /** Команда расформирована. */
    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    /** Действующие участники */
    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class)->whereNull('left_at');
    }

    /** Вся история членства */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Членство капитана команды. */
    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->where('is_captain', true);
    }

    /** Заявки на вступление. */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /** Ссылки-приглашения. */
    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }

    /** Все регистрации на мероприятия. */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Действующие регистрации (подтверждённые и в листе ожидания). */
    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->whereIn('status', RegistrationStatus::activeValues());
    }
}
