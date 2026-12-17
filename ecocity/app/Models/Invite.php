<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invite extends Model
{
    protected $fillable = ['team_id', 'created_by', 'token_hash', 'expires_at', 'max_uses'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'uses' => 'integer',
            'max_uses' => 'integer',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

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

    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Отозвано',
            $this->uses >= $this->max_uses => 'Исчерпано',
            $this->expires_at->isPast() => 'Истёк срок',
            default => 'Действует',
        };
    }

    public function isUsable(): bool
    {
        return $this->statusLabel() === 'Действует';
    }
}
