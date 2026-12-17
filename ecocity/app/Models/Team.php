<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('disbanded_at');
    }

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

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->whereIn('status', RegistrationStatus::activeValues());
    }
}
