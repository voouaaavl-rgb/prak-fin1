<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event_id', 'user_id', 'from_status', 'to_status', 'comment'];

    protected function casts(): array
    {
        return [
            'from_status' => EventStatus::class,
            'to_status' => EventStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
