<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\RegistrationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput();
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => $this->emailRules(),
            'phone' => $this->phoneRules(),
            'password' => $this->passwordRules(),
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkUserContactsUnique($validator)];
    }
}
