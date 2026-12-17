<?php

namespace App\Http\Requests\Teams;

use Illuminate\Contracts\Validation\Validator; // Validator — интерфейс валидатора
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)

/** Проверка фильтров списка команд. */
class TeamIndexRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return true;
    }

    /** Правила валидации полей. */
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

    /** При неверных параметрах фильтра не показываем ошибку, а сбрасываем фильтр. */
    protected function failedValidation(Validator $validator): void {}
}
