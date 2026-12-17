<?php

namespace App\Http\Requests;

use App\Enums\VolunteerApplicationStatus; // VolunteerApplicationStatus — статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)

/** Проверка параметров фильтра списка заявок волонтёров. */
class ApplicationIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::in(array_merge(VolunteerApplicationStatus::values(), ['all']))],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** По умолчанию — заявки на рассмотрении */
    public function status(): string
    {
        return $this->validated('status') ?? VolunteerApplicationStatus::Pending->value;
    }

    /** Строка поиска или null. */
    public function search(): ?string
    {
        return $this->validated('q');
    }
}
