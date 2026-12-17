<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator; // Validator — интерфейс валидатора
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы

/** Проверка фильтров журнала аудита. */
class AuditIndexRequest extends FormRequest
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
            'user' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** Проверенные значения фильтров. */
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
