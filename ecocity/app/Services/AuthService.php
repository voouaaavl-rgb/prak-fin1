<?php

namespace App\Services;

use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Support\Facades\Auth; // Auth — вход, выход и текущий пользователь
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Hash; // Hash — хеширование и проверка паролей (bcrypt)
use Illuminate\Support\Facades\RateLimiter; // RateLimiter — ограничение частоты действий (попыток входа, заявок)
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)
use Illuminate\Validation\ValidationException; // ValidationException — ошибка валидации с сообщениями для полей

/**
 * Регистрация, вход с ограничением попыток, выход и смена пароля.
 * Реализовано вручную на фасадах Auth, Hash, RateLimiter.
 */
class AuthService
{
    private const LOCK_SECONDS = 60;

    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(private AuditLogger $audit) {}

    /** @param array{name: string, email: string, phone: string, password: string} $data */
    public function register(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $this->audit->log('user.registered', $user, [], ['name' => $user->name, 'email' => $user->email], $user);

            return $user;
        });

        Auth::login($user);

        return $user;
    }

    /**
     * @throws ValidationException
     */
    public function login(string $email, string $password, bool $remember, string $ip): User
    {
        $counterKey = 'login:'.$email.'|'.$ip;
        $lockKey = 'login-lock:'.$email.'|'.$ip;

        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            throw ValidationException::withMessages([
                'email' => __('messages.login_throttled', ['seconds' => max(1, RateLimiter::availableIn($lockKey))]),
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($counterKey, 600);
            $this->audit->log('auth.login_failed', $user, [], ['email' => $email], $user);

            if (RateLimiter::attempts($counterKey) >= config('ecocity.login_max_attempts')) {
                RateLimiter::clear($counterKey);
                RateLimiter::hit($lockKey, self::LOCK_SECONDS);

                throw ValidationException::withMessages([
                    'email' => __('messages.login_throttled', ['seconds' => RateLimiter::availableIn($lockKey)]),
                ]);
            }

            throw ValidationException::withMessages(['email' => __('messages.login_failed')]);
        }

        if ($user->is_blocked) {
            $this->audit->log('auth.login_blocked', $user, [], ['email' => $email], $user);

            throw ValidationException::withMessages(['email' => __('messages.user_blocked')]);
        }

        RateLimiter::clear($counterKey);
        Auth::login($user, $remember);
        $this->audit->log('auth.login', $user, [], ['remember' => $remember], $user);

        return $user;
    }

    /** Выход: завершает сессию и обновляет CSRF-токен. */
    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            $this->audit->log('auth.logout', $user, [], [], $user);
        }
        Auth::logout();
    }

    /**
     * Смена пароля: снимает флаг временного пароля и завершает все другие сессии.
     */
    public function changePassword(User $user, string $newPassword, ?string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $newPassword, $currentSessionId) {
            $user->forceFill([
                'password' => $newPassword,
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->when($currentSessionId, fn ($q) => $q->where('id', '!=', $currentSessionId))
                ->delete();

            $this->audit->log('user.password_changed', $user, [], [], $user);
        });

        // обновляет хеш пароля в текущей сессии; остальные сессии
        // отклоняются middleware AuthenticateSession
        Auth::logoutOtherDevices($newPassword);
    }
}
