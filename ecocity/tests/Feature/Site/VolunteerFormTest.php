<?php

namespace Tests\Feature\Site;

use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\DirectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class VolunteerFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DirectionSeeder::class);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'full_name' => 'Айгерим  Садыкова',
            'email' => 'Aigerim@Example.com',
            'phone' => '8 701 555 44 33',
            'participation' => 'individual',
            'team_name' => 'Не сохраняется',
            'direction_id' => Direction::first()->id,
            'time_slots' => ['weekend'],
            'comment' => 'Хочу помогать',
            'consent' => '1',
        ], $override);
    }

    #[TestDox('Заявка сохраняется, при индивидуальном формате название команды не сохраняется')]
    public function test_application_is_created(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post('/volunteer', $this->payload());

        $application = VolunteerApplication::firstOrFail();
        $response->assertRedirect('/volunteer/thanks');
        $this->assertSame('Айгерим Садыкова', $application->full_name);
        $this->assertSame('aigerim@example.com', $application->email);
        $this->assertSame('+77015554433', $application->phone);
        $this->assertNull($application->team_name);
        $this->assertSame(1, $admin->notifications()->count());

        $this->get('/volunteer/thanks')->assertSee('Заявка №'.$application->id);
    }

    #[TestDox('Имя из одного слова и пустые флажки отклоняются, значения формы сохраняются')]
    public function test_validation_keeps_input(): void
    {
        $this->from('/volunteer')->post('/volunteer', $this->payload([
            'full_name' => 'Айгерим',
            'time_slots' => [],
            'participation' => 'team',
            'team_name' => '',
        ]))->assertRedirect('/volunteer')
            ->assertSessionHasErrors(['full_name', 'time_slots', 'team_name'])
            ->assertSessionHasInput('participation', 'team');

        $this->assertSame(0, VolunteerApplication::count());
    }

    #[TestDox('Email существующего пользователя — заявка не создаётся, есть ссылка на вход')]
    public function test_existing_user_email(): void
    {
        User::factory()->create(['email' => 'aigerim@example.com']);

        $this->from('/volunteer')->post('/volunteer', $this->payload())
            ->assertSessionHasErrors(['email' => 'Пользователь с таким адресом электронной почты уже зарегистрирован.']);

        $this->get('/volunteer')->assertSee('Войти в существующую учётную запись');
        $this->assertSame(0, VolunteerApplication::count());
    }

    #[TestDox('Повторная заявка с тем же email, пока первая на рассмотрении, не создаётся')]
    public function test_pending_application_exists(): void
    {
        $this->post('/volunteer', $this->payload());
        $this->post('/volunteer', $this->payload(['phone' => '+77019998877']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, VolunteerApplication::count());
    }

    #[TestDox('Больше volunteer_form_rate_limit заявок в час с одного IP — 429')]
    public function test_rate_limit(): void
    {
        config(['ecocity.volunteer_form_rate_limit' => 2]);

        $this->post('/volunteer', $this->payload(['email' => 'a1@example.com']))->assertRedirect('/volunteer/thanks');
        $this->post('/volunteer', $this->payload(['email' => 'a2@example.com']))->assertRedirect('/volunteer/thanks');
        $this->post('/volunteer', $this->payload(['email' => 'a3@example.com']))->assertStatus(429);

        $this->assertSame(2, VolunteerApplication::count());
    }

    #[TestDox('Заполненное поле-ловушка: «успех», но ничего не сохраняется')]
    public function test_honeypot(): void
    {
        $this->post('/volunteer', $this->payload(['website' => 'http://spam.example']))
            ->assertRedirect('/volunteer/thanks');

        $this->assertSame(0, VolunteerApplication::count());
    }

    #[TestDox('Авторизованный пользователь видит сообщение вместо формы')]
    public function test_authenticated_user_sees_no_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/volunteer')
            ->assertOk()
            ->assertSee('Вы уже участник сообщества')
            ->assertDontSee('Отправить заявку');
    }
}
