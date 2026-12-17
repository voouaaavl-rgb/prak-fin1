<?php

namespace App\Http\Requests\Teams;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team
            ? $this->user()->can('update', $team)
            : $this->user()->can('create', Team::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Team::normalizeName((string) $this->input('name')),
            'description' => trim((string) $this->input('description')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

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
