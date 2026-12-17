<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'team' => ['nullable', Rule::in(['with', 'without'])],
            'status' => ['nullable', Rule::in(['active', 'blocked'])],
            'sort' => ['nullable', Rule::in(['name', '-name', 'created', '-created'])],
        ];
    }

    /** Неверные значения фильтров игнорируются */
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
