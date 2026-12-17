<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RegistrationRules; // RegistrationRules — общие правила регистрации для /register, /volunteer и профиля
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Validator; // Validator — объект валидатора (для дополнительных проверок)

/** Проверка формы профиля. */
class UpdateProfileRequest extends FormRequest
{
    use RegistrationRules; // трейты: RegistrationRules — общие правила полей

    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Подготовка данных перед проверкой (обрезка пробелов, приведение формата). */
    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput();
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => $this->emailRules(),
            'phone' => $this->phoneRules(),
        ];
    }

    /** Дополнительные проверки, которые выполняются после основных правил. */
    public function after(): array
    {
        // уникальность проверяется без учёта собственной записи
        return [fn (Validator $validator) => $this->checkUserContactsUnique($validator, $this->user()->id)];
    }
}
