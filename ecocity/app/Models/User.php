<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Текущее (активное) членство в команде */
    public function membership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    public function currentTeam(): ?Team
    {
        return $this->membership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        $membership = $this->membership;

        return $membership !== null && $membership->team_id === $team->id && $membership->is_captain;
    }

    public function isMemberOf(Team $team): bool
    {
        return $this->membership?->team_id === $team->id;
    }

    public function formattedPhone(): string
    {
        return Phone::format($this->phone);
    }
}
