<?php

namespace App\Http\Requests\Teams;

use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Validator; // Validator — объект валидатора (для дополнительных проверок)

/** Проверка формы создания и редактирования команды. */
class TeamRequest extends FormRequest
{
    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team
            ? $this->user()->can('update', $team)
            : $this->user()->can('create', Team::class);
    }

    /** Подготовка данных перед проверкой (обрезка пробелов, приведение формата). */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Team::normalizeName((string) $this->input('name')),
            'description' => trim((string) $this->input('description')) ?: null,
        ]);
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return ['name' => 'Название команды'];
    }

    /** Уникальность без учёта регистра и повторяющихся пробелов среди активных команд */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('name')) {
                return;
            }
            $team = $this->route('team');
            $taken = Team::active()
                ->where('active_name_key', Team::nameKey($this->input('name')))
                ->when($team instanceof Team, fn ($q) => $q->where('id', '!=', $team->id))
                ->exists();
            if ($taken) {
                $validator->errors()->add('name', __('messages.team_name_taken'));
            }
        }];
    }
}
