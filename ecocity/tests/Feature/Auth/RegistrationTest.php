<?php

namespace Tests\Feature\Auth;

use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use PHPUnit\Framework\Attributes\DataProvider; // DataProvider — набор входных данных для одного теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты регистрации. */
class RegistrationTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Корректные данные формы для теста. */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Айгерим Садыкова',
            'phone' => '+7 (701) 123-45-67',
            'email' => 'aigerim@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $override);
    }

    /** Тест: 1. Регистрация с существующим email в другом регистре отклоняется */
    #[TestDox('1. Регистрация с существующим email в другом регистре отклоняется')]
    public function test_registration_with_existing_email_in_other_case_is_rejected(): void
    {
        User::factory()->create(['email' => 'user@ecocity.wsk']);

        $response = $this->from('/register')->post('/register', $this->payload([
            'email' => '  USER@EcoCity.WSK ',
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'email' => 'Пользователь с таким адресом электронной почты уже зарегистрирован.',
        ]);
        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    /** Разные форматы записи одного телефона. */
    public static function phoneFormats(): array
    {
        return [
            'со скобками и дефисами' => ['+7 (701) 123-45-67'],
            'через восьмёрку' => ['87011234567'],
            'с пробелами' => ['7 701 123 45 67'],
            'слитно с плюсом' => ['+77011234567'],
        ];
    }

    /** Тест: 2. Телефон в формате «$raw» сохраняется в нормализованном виде */
    #[DataProvider('phoneFormats')]
    #[TestDox('2. Телефон в формате «$raw» сохраняется в нормализованном виде')]
    public function test_phone_is_stored_normalized(string $raw): void
    {
        $this->post('/register', $this->payload(['phone' => $raw]))->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'aigerim@example.com', 'phone' => '+77011234567']);
        $this->assertAuthenticated();
    }

    /** Тест: Email сохраняется в нижнем регистре без пробелов */
    #[TestDox('Email сохраняется в нижнем регистре без пробелов')]
    public function test_email_is_lowercased(): void
    {
        $this->post('/register', $this->payload(['email' => ' Aigerim@Example.COM ']))->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'aigerim@example.com']);
    }

    /** Тест: Повторный телефон в другом формате отклоняется */
    #[TestDox('Повторный телефон в другом формате отклоняется')]
    public function test_duplicate_phone_is_rejected(): void
    {
        User::factory()->create(['phone' => '+77011234567']);

        $this->post('/register', $this->payload(['phone' => '8 701 123 45 67']))
            ->assertSessionHasErrors('phone');
    }

    /** Тест: Пароль без цифры не принимается, значения формы сохраняются (кроме пароля) */
    #[TestDox('Пароль без цифры не принимается, значения формы сохраняются (кроме пароля)')]
    public function test_weak_password_is_rejected_and_input_is_kept(): void
    {
        $this->from('/register')->post('/register', $this->payload([
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ]))->assertSessionHasErrors('password')->assertSessionHasInput('name', 'Айгерим Садыкова');

        $this->followingRedirects()->get('/register')->assertDontSee('onlyletters');
    }

    /** Тест: После регистрации пользователь возвращается на исходно запрошенный адрес */
    #[TestDox('После регистрации пользователь возвращается на исходно запрошенный адрес')]
    public function test_registration_redirects_to_intended_url(): void
    {
        $this->get('/profile')->assertRedirect('/login');

        $this->post('/register', $this->payload())->assertRedirect('/profile');
    }
}
