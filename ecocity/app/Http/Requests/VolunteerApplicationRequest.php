<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Concerns\RegistrationRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Предварительная заявка волонтёра с публичной формы /volunteer.
 * Правила email и телефона общие с /register (трейт RegistrationRules).
 */
class VolunteerApplicationRequest extends FormRequest
{
    use RegistrationRules;

    public const EMAIL_HAS_ACCOUNT = 'email_has_account';

    public function authorize(): bool
    {
        // форма доступна только гостям
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput();
        $this->merge([
            'full_name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('full_name'))),
            'team_name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('team_name'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            // только буквы, пробел и дефис, минимум два слова
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}-]+(?: [\p{L}-]+)+$/u'],
            'email' => $this->emailRules(),
            'phone' => $this->phoneRules(),
            'participation' => ['required', Rule::in(ParticipationFormat::values())],
            'team_name' => ['nullable', 'required_if:participation,'.ParticipationFormat::Team->value, 'string', 'min:3', 'max:50'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*' => ['string', 'distinct', Rule::in(TimeSlot::values())],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'Укажите имя и фамилию: только буквы, пробел и дефис, минимум два слова.',
            'team_name.required_if' => 'Укажите название команды для участия в составе команды.',
            'time_slots.required' => 'Выберите хотя бы один удобный вариант времени.',
            'time_slots.min' => 'Выберите хотя бы один удобный вариант времени.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
            'direction_id.required' => 'Выберите предпочтительное направление.',
            'participation.required' => 'Выберите формат участия.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('email')) {
                return;
            }
            $email = $this->input('email');

            if (User::where('email', $email)->exists()) {
                // шаблон покажет ссылку на страницу входа
                $validator->errors()->add('email', __('messages.email_taken'));
                session()->flash(self::EMAIL_HAS_ACCOUNT, true);

                return;
            }

            $pending = VolunteerApplication::where('email', $email)
                ->where('status', VolunteerApplicationStatus::Pending->value)
                ->exists();
            if ($pending) {
                $validator->errors()->add('email', __('messages.application_pending_exists'));
            }
        }];
    }

    /** Поле-ловушка для ботов заполнено */
    public function isBot(): bool
    {
        return filled($this->input('website'));
    }

    /** @return array<string, mixed> */
    public function applicationData(): array
    {
        $format = ParticipationFormat::from($this->validated('participation'));

        return [
            'full_name' => $this->validated('full_name'),
            'email' => $this->validated('email'),
            'phone' => $this->normalizedPhone(),
            'participation' => $format,
            // при индивидуальном формате название команды не сохраняется
            'team_name' => $format === ParticipationFormat::Team ? $this->validated('team_name') : null,
            'direction_id' => (int) $this->validated('direction_id'),
            'time_slots' => array_values($this->validated('time_slots')),
            'comment' => $this->validated('comment'),
            'ip_address' => $this->ip(),
        ];
    }
}
