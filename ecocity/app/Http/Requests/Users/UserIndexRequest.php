<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\Validator; // Validator — интерфейс валидатора
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)

/** Проверка фильтров списка пользователей. */
class UserIndexRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    /** Правила валидации полей. */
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

    /** При неверных параметрах фильтра не показываем ошибку, а сбрасываем фильтр. */
    protected function failedValidation(Validator $validator): void {}
}
