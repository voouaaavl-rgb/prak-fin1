<?php

namespace App\Models;

use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Support\Phone; // Phone — нормализация телефонов Казахстана/России к виду +7XXXXXXXXXX
use Illuminate\Database\Eloquent\Factories\HasFactory; // HasFactory — подключает фабрику тестовых данных к модели
use Illuminate\Database\Eloquent\Relations\HasMany; // HasMany — связь «один ко многим»
use Illuminate\Database\Eloquent\Relations\HasOne; // HasOne — связь «один к одному»
use Illuminate\Foundation\Auth\User as Authenticatable; // Authenticatable (псевдоним User) — базовая модель пользователя с поддержкой входа
use Illuminate\Notifications\Notifiable; // Notifiable — позволяет пользователю получать уведомления

/** Модель пользователя, таблица users. */
class User extends Authenticatable
{
    use HasFactory, Notifiable; // трейты: HasFactory — фабрика тестовых данных; Notifiable — получение уведомлений

    /**
     * role, is_blocked, must_change_password никогда не заполняются из запроса.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $attributes = [
        'role' => 'user',
        'is_blocked' => false,
        'must_change_password' => false,
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    /** Пользователь — администратор. */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Текущее (активное) членство в команде */
    public function membership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at');
    }

    /** Все членства пользователя в командах (включая прошлые). */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Заявки пользователя в команды. */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /** Текущая команда пользователя или null. */
    public function currentTeam(): ?Team
    {
        return $this->membership?->team;
    }

    /** Является ли пользователь капитаном указанной команды. */
    public function isCaptainOf(Team $team): bool
    {
        $membership = $this->membership;

        return $membership !== null && $membership->team_id === $team->id && $membership->is_captain;
    }

    /** Состоит ли пользователь в указанной команде. */
    public function isMemberOf(Team $team): bool
    {
        return $this->membership?->team_id === $team->id;
    }

    /** Телефон в виде +7 (XXX) XXX-XX-XX. */
    public function formattedPhone(): string
    {
        return Phone::format($this->phone);
    }
}
