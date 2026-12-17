<?php

namespace App\Http\Requests;

use App\Enums\VolunteerApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplicationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_merge(VolunteerApplicationStatus::values(), ['all']))],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** По умолчанию — заявки на рассмотрении */
    public function status(): string
    {
        return $this->validated('status') ?? VolunteerApplicationStatus::Pending->value;
    }

    public function search(): ?string
    {
        return $this->validated('q');
    }
}
