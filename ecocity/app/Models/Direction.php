<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; // HasFactory — подключает фабрику тестовых данных к модели
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\HasMany; // HasMany — связь «один ко многим»

/** Модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions. */
class Direction extends Model
{
    use HasFactory; // трейты: HasFactory — фабрика тестовых данных

    protected $fillable = ['name', 'slug', 'description', 'placeholder', 'icon', 'sort'];

    /** Мероприятия этого направления. */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** Картинка-заглушка направления для мероприятий без своего изображения. */
    public function placeholderUrl(): string
    {
        return asset('images/placeholders/'.$this->placeholder);
    }
}
