<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка решения капитана по заявке (необязательный комментарий). */
class DecideJoinRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->route('joinRequest'));
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['comment' => 'Комментарий'];
    }
}
