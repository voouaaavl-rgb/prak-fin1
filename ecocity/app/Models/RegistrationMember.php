<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)

/** Модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия. */
class RegistrationMember extends Model
{
    protected $fillable = ['registration_id', 'user_id'];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'attendance_marked_at' => 'datetime',
        ];
    }

    /** Регистрация, к которой относится участник. */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** Участник. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
