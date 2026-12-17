<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuditTest extends TestCase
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

    #[TestDox('3. Обычный пользователь получает 403 на /audit')]
    public function test_user_forbidden(): void
    {
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())->get('/audit')->assertForbidden();
    }

    #[TestDox('Вход и неудачная попытка входа записываются с IP; пароль в журнал не попадает')]
    public function test_login_is_logged_without_password(): void
    {
        $this->post(route('login'), ['email' => 'user01@ecocity.wsk', 'password' => 'wrong-password1']);
        $this->post(route('login'), ['email' => 'user01@ecocity.wsk', 'password' => 'userpass1']);

        $failed = AuditLog::where('action', 'auth.login_failed')->latest('id')->first();
        $this->assertNotNull($failed->ip_address);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);
        $this->assertFalse(AuditLog::where('new_values', 'like', '%wrong-password1%')->orWhere('old_values', 'like', '%userpass1%')->exists());
    }

    #[TestDox('Фильтры журнала и пагинация по 25 записей')]
    public function test_filters_and_pagination(): void
    {
        for ($i = 0; $i < 30; $i++) {
            AuditLog::create(['action' => 'team.updated', 'subject_type' => 'team', 'subject_id' => 1, 'user_id' => $this->admin()->id]);
        }
        AuditLog::create(['action' => 'event.status_changed', 'subject_type' => 'event', 'subject_id' => 3, 'user_id' => null]);

        $response = $this->actingAs($this->admin())->get('/audit?type=team');
        $response->assertOk()->assertSee('Найдено записей: 30');
        $this->assertCount(25, $response->viewData('logs')->items());

        $this->actingAs($this->admin())->get('/audit?user=system&action=event.status_changed')
            ->assertSee('Смена статуса мероприятия')->assertSee('Система');
    }

    #[TestDox('Записи журнала нельзя изменить или удалить средствами приложения')]
    public function test_audit_log_is_immutable(): void
    {
        $log = AuditLog::create(['action' => 'auth.login', 'user_id' => $this->admin()->id]);

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'auth.logout']);
    }
}
