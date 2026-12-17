<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptaincyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            // передача капитанства подтверждается текущим паролем капитана
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.current_password' => __('messages.current_password_wrong'),
            'user_id.required' => 'Выберите нового капитана.',
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'Новый капитан', 'password' => 'Ваш пароль'];
    }
}
