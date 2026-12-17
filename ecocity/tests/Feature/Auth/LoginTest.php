<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog; // AuditLog — запись журнала аудита
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты входа и выхода. */
class LoginTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Тест: Вход по email без учёта регистра и запись в журнал аудита */
    #[TestDox('Вход по email без учёта регистра и запись в журнал аудита')]
    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create(['email' => 'user01@ecocity.wsk']);

        $this->post('/login', ['email' => 'USER01@ecocity.wsk', 'password' => 'password1'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $user->id)->exists());
    }

    /** Тест: Неверный пароль — сообщение из Приложения Б */
    #[TestDox('Неверный пароль — сообщение из Приложения Б')]
    public function test_wrong_password(): void
    {
        User::factory()->create(['email' => 'user01@ecocity.wsk']);

        $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'nope12345'])
            ->assertSessionHasErrors(['email' => 'Неверный адрес электронной почты или пароль.']);
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.login_failed')->exists());
    }

    /** Тест: После login_max_attempts неудачных попыток вход блокируется с числом секунд */
    #[TestDox('После login_max_attempts неудачных попыток вход блокируется с числом секунд')]
    public function test_login_is_throttled(): void
    {
        config(['ecocity.login_max_attempts' => 3]);
        User::factory()->create(['email' => 'user01@ecocity.wsk']);

        for ($i = 0; $i < 2; $i++) {
            $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'wrong1234']);
        }
        $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'wrong1234'])
            ->assertSessionHasErrors('email');

        $response = $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'password1']);
        $response->assertSessionHasErrors('email');
        $this->assertMatchesRegularExpression(
            '/^Слишком много попыток входа\. Повторите через \d+ сек\.$/u',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    /** Тест: Заблокированный пользователь не может войти */
    #[TestDox('Заблокированный пользователь не может войти')]
    public function test_blocked_user_cannot_log_in(): void
    {
        User::factory()->blocked()->create(['email' => 'user30@ecocity.wsk']);

        $this->post('/login', ['email' => 'user30@ecocity.wsk', 'password' => 'password1'])
            ->assertSessionHasErrors(['email' => 'Ваша учётная запись заблокирована. Обратитесь к администратору.']);
        $this->assertGuest();
    }

    /** Тест: Пользователь, заблокированный во время сессии, выходит при следующем запросе */
    #[TestDox('Пользователь, заблокированный во время сессии, выходит при следующем запросе')]
    public function test_blocked_during_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk();

        $user->forceFill(['is_blocked' => true])->save();

        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    /** Тест: GET /logout возвращает 405, выход — только POST */
    #[TestDox('GET /logout возвращает 405, выход — только POST')]
    public function test_logout_requires_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    /** Тест: Временный пароль: все страницы ведут на /profile/password до смены пароля */
    #[TestDox('Временный пароль: все страницы ведут на /profile/password до смены пароля')]
    public function test_must_change_password(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get('/profile')->assertRedirect('/profile/password');
        $this->actingAs($user)->get('/profile/password')->assertOk();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password1',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/profile');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get('/profile')->assertOk();
    }
}
