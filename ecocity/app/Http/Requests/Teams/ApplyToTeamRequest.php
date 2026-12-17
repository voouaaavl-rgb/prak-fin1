<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка заявки на вступление (необязательный комментарий). */
class ApplyToTeamRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('apply', $this->route('team'));
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
