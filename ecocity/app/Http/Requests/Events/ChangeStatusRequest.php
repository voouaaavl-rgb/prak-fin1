<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)

/** Проверка формы смены статуса мероприятия. */
class ChangeStatusRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    /** Подготовка данных перед проверкой (обрезка пробелов, приведение формата). */
    protected function prepareForValidation(): void
    {
        $this->merge(['comment' => trim((string) $this->input('comment')) ?: null]);
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EventStatus::class)],
            'comment' => [
                Rule::requiredIf($this->input('status') === EventStatus::Cancelled->value),
                'nullable', 'string', 'max:1000',
                $this->input('status') === EventStatus::Cancelled->value ? 'min:10' : 'min:0',
            ],
        ];
    }

    /** Русские тексты ошибок валидации. */
    public function messages(): array
    {
        return [
            'comment.required' => 'Укажите причину отмены.',
            'comment.min' => 'Причина отмены — не менее 10 символов.',
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['status' => 'Новый статус', 'comment' => 'Комментарий'];
    }

    /** Новый статус в виде enum. */
    public function status(): EventStatus
    {
        return EventStatus::from($this->validated('status'));
    }
}
