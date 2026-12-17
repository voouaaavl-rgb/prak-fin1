<?php

namespace App\Http\Requests;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)

/**
 * Параметры GET-фильтров списка мероприятий.
 * Неверные значения не ломают страницу, а просто игнорируются.
 */
class EventFilterRequest extends FormRequest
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
            'direction' => ['nullable', 'integer', 'exists:directions,id'],
            'status' => ['nullable', Rule::in(EventStatus::values())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['date', 'free'])],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        $data = [];
        foreach (array_keys($this->rules()) as $key) {
            $value = $this->query($key);
            $data[$key] = $this->validator->errors()->has($key) ? null : $value;
        }
        if (! $this->user()?->isAdmin() && ($data['status'] ?? null) === EventStatus::Draft->value) {
            $data['status'] = null;
        }

        return $data;
    }

    /** Ошибки фильтров не прерывают запрос */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void {}
}
