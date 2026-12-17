<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'user' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function filters(): array
    {
        $data = [];
        foreach (array_keys($this->rules()) as $key) {
            $data[$key] = $this->validator->errors()->has($key) ? null : $this->query($key);
        }

        return $data;
    }

    protected function failedValidation(Validator $validator): void {}
}
