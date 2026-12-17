<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RegistrationRules; // RegistrationRules — общие правила регистрации для /register, /volunteer и профиля
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка формы смены пароля: текущий пароль и надёжность нового. */
class ChangePasswordRequest extends FormRequest
{
    use RegistrationRules; // трейты: RegistrationRules — общие правила полей

    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => array_merge($this->passwordRules(), ['different:current_password']),
        ];
    }

    /** Русские тексты ошибок валидации. */
    public function messages(): array
    {
        return [
            'current_password.current_password' => __('messages.current_password_wrong'),
            'password.different' => 'Новый пароль должен отличаться от текущего.',
        ];
    }
}
