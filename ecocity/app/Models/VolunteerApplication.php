<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    /**
     * status и поля рассмотрения меняются только сервисом.
     *
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation',
        'team_name',
        'direction_id',
        'time_slots',
        'comment',
        'ip_address',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'participation' => ParticipationFormat::class,
            'time_slots' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return list<string> */
    public function timeSlotLabels(): array
    {
        return array_values(array_filter(array_map(
            fn ($slot) => TimeSlot::tryFrom($slot)?->label(),
            $this->time_slots ?? []
        )));
    }
}
