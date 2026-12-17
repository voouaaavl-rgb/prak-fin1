<?php

namespace App\Http\Requests\Concerns;

use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Phone; // Phone — нормализация телефонов Казахстана/России к виду +7XXXXXXXXXX
use Closure; // Closure — анонимная функция
use Illuminate\Validation\Rules\Password; // Password — правило надёжности пароля
use Illuminate\Validation\Validator; // Validator — объект валидатора (для дополнительных проверок)

/**
 * Общие правила регистрации для /register, /volunteer и профиля.
 * Правила не дублируются: все формы берут их отсюда.
 */
trait RegistrationRules
{
    /** email приводится к нижнему регистру и обрезаются пробелы */
    protected function normalizeEmailInput(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /** @return array<int, mixed> */
    protected function emailRules(): array
    {
        return ['required', 'string', 'email:rfc', 'max:255'];
    }

    /** @return array<int, mixed> */
    protected function phoneRules(): array
    {
        return [
            'required',
            'string',
            'max:30',
            function (string $attribute, mixed $value, Closure $fail) {
                if (Phone::normalize(is_string($value) ? $value : null) === null) {
                    $fail(__('messages.phone_invalid'));
                }
            },
        ];
    }

    /** @return array<int, mixed> */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers(), 'max:255'];
    }

    /**
     * Уникальность email и телефона среди пользователей (без учёта собственной записи).
     */
    protected function checkUserContactsUnique(Validator $validator, ?int $ignoreUserId = null): void
    {
        if (! $validator->errors()->has('email')) {
            $emailTaken = User::where('email', $this->input('email'))
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists();
            if ($emailTaken) {
                $validator->errors()->add('email', __('messages.email_taken'));
            }
        }

        if (! $validator->errors()->has('phone')) {
            $phoneTaken = User::where('phone', $this->normalizedPhone())
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists();
            if ($phoneTaken) {
                $validator->errors()->add('phone', __('messages.phone_taken'));
            }
        }
    }

    /** Телефон, приведённый к виду +7XXXXXXXXXX, или null, если номер некорректный. */
    public function normalizedPhone(): ?string
    {
        return Phone::normalize((string) $this->input('phone'));
    }
}
