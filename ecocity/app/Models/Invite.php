<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder; // Builder — построитель запросов Eloquent
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель ссылки-приглашения в команду, таблица invites. В БД хранится только хеш токена. */
class Invite extends Model
{
    protected $fillable = ['team_id', 'created_by', 'token_hash', 'expires_at', 'max_uses'];

    protected $hidden = ['token_hash'];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'uses' => 'integer',
            'max_uses' => 'integer',
        ];
    }

    /** SHA-256 хеш токена приглашения. */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Команда, в которую приглашают. */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Капитан, создавший приглашение. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Действующие приглашения: не отозваны, не просрочены, не исчерпаны */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->whereColumn('uses', '<', 'max_uses');
    }

    /** Состояние приглашения для вывода: действует, истекло, исчерпано, отозвано. */
    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            $this->uses >= $this->max_uses => 'Исчерпано',
            $this->expires_at->isPast() => 'Истёк срок',
            default => 'Действует',
        };
    }

    /** Можно ли сейчас воспользоваться приглашением. */
    public function isUsable(): bool
    {
        return $this->statusLabel() === 'Действует';
    }
}
