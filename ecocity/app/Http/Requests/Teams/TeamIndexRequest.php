<?php

namespace App\Http\Requests\Teams;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            'free' => ['nullable', 'boolean'],
            'disbanded' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['name', '-name', 'members', '-members'])],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        $data = [];
        foreach (array_keys($this->rules()) as $key) {
            $data[$key] = $this->validator->errors()->has($key) ? null : $this->query($key);
        }
        // расформированные показываются только администратору
        if (! $this->user()->isAdmin()) {
            $data['disbanded'] = null;
        }

        return $data;
    }

    protected function failedValidation(Validator $validator): void {}
}
