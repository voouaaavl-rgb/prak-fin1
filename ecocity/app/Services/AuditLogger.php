<?php

namespace App\Services;

use App\Models\AuditLog; // AuditLog — запись журнала аудита
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)

/**
 * Запись событий в журнал аудита. Пароли, токены и хеши не сохраняются.
 */
class AuditLogger
{
    private const SECRET_KEYS = [
        'password', 'password_confirmation', 'current_password', 'temp_password',
        'remember_token', 'token', 'token_hash', '_token',
    ];

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function log(
        string $action,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?User $actor = null,
        bool $system = false,
    ): AuditLog {
        $actor = $system ? null : ($actor ?? auth()->user());

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? strtolower(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'ip_address' => $this->ip(),
        ]);
    }

    /**
     * Изменённые поля модели до сохранения: [старые, новые].
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function diff(Model $model): array
    {
        $new = $model->getDirty();
        $old = array_intersect_key($model->getOriginal(), $new);

        return [$this->normalize($old), $this->normalize($new)];
    }

    /** @param array<string, mixed> $values */
    private function clean(array $values): array
    {
        foreach (array_keys($values) as $key) {
            if (in_array(strtolower((string) $key), self::SECRET_KEYS, true) || str_contains(strtolower((string) $key), 'password')) {
                unset($values[$key]);
            }
        }

        return $this->normalize($values);
    }

    /** @param array<string, mixed> $values */
    private function normalize(array $values): array
    {
        return array_map(function ($value) {
            if ($value instanceof \BackedEnum) {
                return $value->value;
            }
            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }

            return $value;
        }, $values);
    }

    /** IP-адрес текущего запроса (в консоли — null). */
    private function ip(): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        return request()->ip();
    }
}
