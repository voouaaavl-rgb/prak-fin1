<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка передачи капитанства: выбранный участник и текущий пароль. */
class TransferCaptaincyRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            // передача капитанства подтверждается текущим паролем капитана
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    /** Русские тексты ошибок валидации. */
    public function messages(): array
    {
        return [
            'password.current_password' => __('messages.current_password_wrong'),
            'user_id.required' => 'Выберите нового капитана.',
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['user_id' => 'Новый капитан', 'password' => 'Ваш пароль'];
    }
}
