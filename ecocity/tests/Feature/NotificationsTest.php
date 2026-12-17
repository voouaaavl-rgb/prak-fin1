<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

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

    #[TestDox('Попытка отметить чужое уведомление — 404')]
    public function test_foreign_notification_404(): void
    {
        $foreign = $this->user(1)->unreadNotifications()->first();

        $this->actingAs($this->user(2))->post(route('notifications.read', $foreign->id))->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
    }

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
