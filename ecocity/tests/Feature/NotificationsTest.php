<?php

namespace Tests\Feature;

use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use App\Services\Notifier; // Notifier — внутренние уведомления
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты уведомлений. */
class NotificationsTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Перед каждым тестом: заполнение тестовой базы демонстрационными данными. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Пользователь по номеру (user01 … user30). */
    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    /** Тест: Счётчик непрочитанных в шапке и отметка одного и всех уведомлений */
    #[TestDox('Счётчик непрочитанных в шапке и отметка одного и всех уведомлений')]
    public function test_mark_read(): void
    {
        $user = $this->user(1); // 2 непрочитанных + 1 прочитанное
        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Непрочитанных: 2');

        $first = $user->unreadNotifications()->first();
        $this->actingAs($user)->post(route('notifications.read', $first->id))->assertSessionHas('success');
        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->actingAs($user)->post(route('notifications.read-all'))->assertSessionHas('success');
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    /** Тест: Попытка отметить чужое уведомление — 404 */
    #[TestDox('Попытка отметить чужое уведомление — 404')]
    public function test_foreign_notification_404(): void
    {
        $foreign = $this->user(1)->unreadNotifications()->first();

        $this->actingAs($this->user(2))->post(route('notifications.read', $foreign->id))->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
    }

    /** Тест: При откате транзакции уведомления не появляются */
    #[TestDox('При откате транзакции уведомления не появляются')]
    public function test_no_notification_on_rollback(): void
    {
        $user = $this->user(5);
        $before = $user->notifications()->count();

        try {
            DB::transaction(function () use ($user) {
                app(Notifier::class)->send($user, 'test.event', 'Не должно появиться');
                throw new \RuntimeException('откат');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame($before, $user->notifications()->count());

        DB::transaction(fn () => app(Notifier::class)->send($user, 'test.event', 'Появится после фиксации'));
        $this->assertSame($before + 1, $user->notifications()->count());
    }

    /** Тест: Новая заявка в команду — уведомление капитану */
    #[TestDox('Новая заявка в команду — уведомление капитану')]
    public function test_new_join_request_notifies_captain(): void
    {
        $team = Team::where('name', 'Городские садовники')->first();
        $this->actingAs($this->user(29))->post(route('join-requests.store', $team), ['message' => 'Хочу с вами'])->assertSessionHas('success');

        $notification = $this->user(24)->unreadNotifications()->first();
        $this->assertSame('join_request.created', $notification->data['event']);
        $this->assertStringContainsString('Городские садовники', $notification->data['text']);
    }
}
