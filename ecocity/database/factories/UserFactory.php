<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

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

    public function admin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = UserRole::Admin);
    }

    public function blocked(string $reason = 'Нарушение правил сообщества'): static
    {
        return $this->afterMaking(function (User $user) use ($reason) {
            $user->is_blocked = true;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
        });
    }
}
