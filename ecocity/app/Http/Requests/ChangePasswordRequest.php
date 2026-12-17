<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => array_merge($this->passwordRules(), ['different:current_password']),
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => __('messages.current_password_wrong'),
            'password.different' => 'Новый пароль должен отличаться от текущего.',
        ];
    }
}
