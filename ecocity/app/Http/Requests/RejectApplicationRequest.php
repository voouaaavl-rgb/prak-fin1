<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка формы отклонения заявки волонтёра (обязательна причина). */
class RejectApplicationRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()?->can('review', $this->route('application')) ?? false;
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
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['reason' => 'Причина отклонения'];
    }
}
