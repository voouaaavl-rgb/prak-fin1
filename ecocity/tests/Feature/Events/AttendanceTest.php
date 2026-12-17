<?php

namespace Tests\Feature\Events;

use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AttendanceTest extends TestCase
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

    private function members(int $eventId)
    {
        return RegistrationMember::whereHas('registration', fn ($q) => $q->where('event_id', $eventId))->get();
    }

    #[TestDox('Отметки сохраняются одним POST-запросом и сбрасывают кэш статистики')]
    public function test_save_attendance(): void
    {
        $event = Event::find(5);
        $event->forceFill(['ends_at' => now()->subDays(2), 'starts_at' => now()->subDays(2)->subHours(3)])->save();
        $before = app(StatsService::class)->get();
        $this->assertTrue(Cache::has('ecocity.stats'));

        $members = $this->members(5);
        $present = $members->take(3)->pluck('id')->all();

        $this->actingAs($this->admin())
            ->post(route('events.attendance', $event), ['attended' => $present])
            ->assertSessionHas('success');

        $this->assertSame(3, RegistrationMember::whereIn('id', $members->pluck('id'))->where('attended', true)->count());
        $this->assertSame($members->count() - 3, RegistrationMember::whereIn('id', $members->pluck('id'))->where('attended', false)->count());
        $this->assertFalse(Cache::has('ecocity.stats'));
        $this->assertNotSame($before, app(StatsService::class)->get());
    }

    #[TestDox('Через 7 дней после окончания отметки только для просмотра')]
    public function test_attendance_read_only_after_7_days(): void
    {
        $event = Event::find(5); // завершилось 20 дней назад

        $this->actingAs($this->admin())
            ->post(route('events.attendance', $event), ['attended' => []])
            ->assertSessionHas('error', 'Срок изменения отметок присутствия истёк — доступен только просмотр.');
        $this->assertSame(10, $this->members(5)->where('attended', true)->count());

        $this->actingAs($this->admin())->get('/events/5')->assertSee('доступен только просмотр')->assertDontSee('Сохранить отметки');
    }

    #[TestDox('Присутствие отмечается только для завершённого мероприятия и только администратором')]
    public function test_only_completed_and_admin(): void
    {
        $this->actingAs($this->admin())->post(route('events.attendance', Event::find(4)), ['attended' => []])->assertSessionHas('error');
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())
            ->post(route('events.attendance', Event::find(5)), ['attended' => []])->assertForbidden();
    }
}
