<?php

namespace App\Models;

use App\Enums\MembershipEndReason; // MembershipEndReason — причина выхода участника из команды (сам вышел, исключён, заблокирован, команда расформирована)
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель членства пользователя в команде, таблица team_members. Выход хранится в left_at. */
class TeamMember extends Model
{
    protected $fillable = ['team_id', 'user_id', 'is_captain', 'joined_at'];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'end_reason' => MembershipEndReason::class,
        ];
    }

    /** Команда. */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Участник. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Участник сейчас в команде (left_at пуст). */
    public function isActive(): bool
    {
        return $this->left_at === null;
    }
}
