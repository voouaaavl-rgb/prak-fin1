<?php

namespace App\Models;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель заявки на вступление в команду, таблица join_requests. */
class JoinRequest extends Model
{
    protected $fillable = ['team_id', 'user_id', 'message'];

    protected $attributes = [
        'status' => 'pending',
    ];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'status' => JoinRequestStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /** Команда, в которую подана заявка. */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Пользователь, подавший заявку. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Кто рассмотрел заявку. */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
