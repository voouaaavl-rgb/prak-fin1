<?php

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;

class ExcludeRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exclude', $this->route('registration'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['reason' => 'Причина исключения'];
    }
}
