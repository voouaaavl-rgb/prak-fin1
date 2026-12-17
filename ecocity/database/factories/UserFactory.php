<?php

namespace Database\Factories;

use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Database\Eloquent\Factories\Factory; // Factory — фабрика тестовых записей
use Illuminate\Support\Facades\Hash; // Hash — хеширование и проверка паролей (bcrypt)
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** Значения полей по умолчанию для тестового пользователя. */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+77'.fake()->unique()->numerify('#########'),
            'password' => static::$password ??= Hash::make('password1'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Состояние фабрики: администратор. */
    public function admin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = UserRole::Admin);
    }

    /** Состояние фабрики: заблокированный пользователь. */
    public function blocked(string $reason = 'Нарушение правил сообщества'): static
    {
        return $this->afterMaking(function (User $user) use ($reason) {
            $user->is_blocked = true;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
        });
    }
}
