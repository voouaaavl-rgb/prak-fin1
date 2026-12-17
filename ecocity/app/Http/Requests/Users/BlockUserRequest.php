<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка формы блокировки пользователя (причина не короче 5 символов). */
class BlockUserRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    /** Подготовка данных перед проверкой (обрезка пробелов, приведение формата). */
    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['reason' => 'Причина блокировки'];
    }
}
