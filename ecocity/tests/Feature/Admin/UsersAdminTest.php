<?php

namespace Tests\Feature\Admin;

use App\Enums\MembershipEndReason;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class UsersAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    #[TestDox('Поиск по телефону работает при вводе в любом формате')]
    public function test_phone_search_any_format(): void
    {
        $phone = $this->user(7)->phone; // +7701…
        $local = '8 ('.substr($phone, 2, 3).') '.substr($phone, 5, 3).'-'.substr($phone, 8, 2).'-'.substr($phone, 10, 2);

        $this->actingAs($this->admin())
            ->get('/users?q='.urlencode($local))
            ->assertOk()
            ->assertSee($this->user(7)->email)
            ->assertDontSee($this->user(8)->email);
    }

    #[TestDox('Фильтры и сортировка: заблокированные без команды')]
    public function test_filters(): void
    {
        $this->actingAs($this->admin())
            ->get('/users?status=blocked&team=without')
            ->assertOk()
            ->assertSee('user30@ecocity.wsk')
            ->assertDontSee('user01@ecocity.wsk');
    }

    #[TestDox('CSV: UTF-8 с BOM, разделитель «;», русские заголовки, текущая выборка')]
    public function test_csv_export(): void
    {
        $response = $this->actingAs($this->admin())->get('/users/export.csv?team=with&sort=name');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = preg_split('/\r?\n/', trim(substr($csv, 3)));
        $this->assertSame('Имя;Телефон;Email;Команда;Капитан;Статус;"Причина блокировки";"Дата регистрации"', $lines[0]);
        // в командах состоят user01–user26
        $this->assertCount(1 + 26, $lines);
        $this->assertStringNotContainsString('admin@ecocity.wsk', $csv);
    }

    #[TestDox('3. Обычный пользователь получает 403 на /users')]
    public function test_user_gets_403(): void
    {
        $this->actingAs($this->user(1))->get('/users')->assertForbidden();
        $this->actingAs($this->user(1))->get('/users/export.csv')->assertForbidden();
        $this->actingAs($this->user(1))->post(route('users.block', $this->user(2)), ['reason' => 'Проверка'])->assertForbidden();
    }

    #[TestDox('Блокировка исключает из команды, причина обязательна')]
    public function test_block_member(): void
    {
        $user = $this->user(3);

        $this->actingAs($this->admin())->post(route('users.block', $user), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin())->post(route('users.block', $user), ['reason' => 'Спам в комментариях'])->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->is_blocked);
        $this->assertSame('Спам в комментариях', $user->blocked_reason);
        $this->assertNull($user->membership);
        $this->assertSame(MembershipEndReason::Blocked, TeamMember::where('user_id', $user->id)->latest('id')->first()->end_reason);
    }

    #[TestDox('Капитана команды с участниками заблокировать нельзя; администратора — тоже')]
    public function test_block_captain_and_admin_forbidden(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.block', $this->user(1)), ['reason' => 'Проверка правил'])
            ->assertSessionHas('error', __('messages.captain_block_has_members', ['team' => 'Зелёный патруль']));
        $this->assertFalse($this->user(1)->is_blocked);

        $this->actingAs($this->admin())
            ->post(route('users.block', $this->admin()), ['reason' => 'Проверка правил'])
            ->assertSessionHas('error', __('messages.cannot_block_admin'));
    }

    #[TestDox('Блокировка единственного участника расформировывает команду')]
    public function test_block_sole_member_disbands(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.block', $this->user(26)), ['reason' => 'Проверка правил'])
            ->assertSessionHas('success');

        $this->assertNotNull(Team::where('name', 'Одиночка')->first()->disbanded_at);
    }

    #[TestDox('Заблокированный во время сессии разлогинивается при следующем запросе')]
    public function test_blocked_user_is_logged_out(): void
    {
        $user = $this->user(4);
        $this->actingAs($user)->get('/profile')->assertOk();

        $user->forceFill(['is_blocked' => true, 'blocked_reason' => 'Проверка'])->save();

        $this->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
