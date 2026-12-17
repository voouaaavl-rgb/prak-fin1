<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['comment' => trim((string) $this->input('comment')) ?: null]);
    }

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

    public function messages(): array
    {
        return [
            'comment.required' => 'Укажите причину отмены.',
            'comment.min' => 'Причина отмены — не менее 10 символов.',
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'Новый статус', 'comment' => 'Комментарий'];
    }

    public function status(): EventStatus
    {
        return EventStatus::from($this->validated('status'));
    }
}
