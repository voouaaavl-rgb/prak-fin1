<?php

namespace App\Models;

use App\Enums\ParticipationFormat; // ParticipationFormat — формат участия в заявке волонтёра: индивидуально или в составе команды
use App\Enums\TimeSlot; // TimeSlot — удобное время участия из анкеты волонтёра (утро, день, вечер, выходные)
use App\Enums\VolunteerApplicationStatus; // VolunteerApplicationStatus — статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель заявки волонтёра с сайта, таблица volunteer_applications. */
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

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'participation' => ParticipationFormat::class,
            'time_slots' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Выбранное направление. */
    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    /** Администратор, рассмотревший заявку. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Пользователь, созданный при одобрении. */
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
