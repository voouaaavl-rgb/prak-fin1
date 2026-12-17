<?php

namespace App\Models;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель записи истории статусов мероприятия, таблица event_status_histories. */
class EventStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['event_id', 'user_id', 'from_status', 'to_status', 'comment'];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'from_status' => EventStatus::class,
            'to_status' => EventStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /** Мероприятие, к которому относится запись. */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** Кто сменил статус (null — система). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
