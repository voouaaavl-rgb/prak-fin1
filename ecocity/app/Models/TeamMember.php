<?php

namespace App\Models;

use App\Enums\MembershipEndReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMember extends Model
{
    protected $fillable = ['team_id', 'user_id', 'is_captain', 'joined_at'];

    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'end_reason' => MembershipEndReason::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->left_at === null;
    }
}
