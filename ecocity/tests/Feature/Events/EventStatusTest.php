<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Mail\EventCancelledMail; // EventCancelledMail — письмо об отмене мероприятия — отправляется через очередь (database)
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use Illuminate\Mail\SendQueuedMailable; // SendQueuedMailable — задача очереди, отправляющая письмо
use Illuminate\Support\Facades\Queue; // Queue — очередь задач
use PHPUnit\Framework\Attributes\DataProvider; // DataProvider — набор входных данных для одного теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты смены статусов мероприятия. */
class EventStatusTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Перед каждым тестом: заполнение тестовой базы демонстрационными данными. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Демонстрационный администратор. */
    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    /** Все пары статусов, переход между которыми запрещён */
    public static function invalidTransitions(): array
    {
        $cases = [];
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if ($from !== $to && ! $from->canTransitionTo($to)) {
                    $cases[$from->value.' → '.$to->value] = [$from, $to];
                }
            }
        }

        return $cases;
    }

    /** Тест: 5. Недопустимый переход статуса отклоняется: $from → $to */
    #[TestDox('5. Недопустимый переход статуса отклоняется: $from → $to')]
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected(EventStatus $from, EventStatus $to): void
    {
        $event = Event::find(8);
        $event->forceFill(['status' => $from, 'cancel_reason' => $from === EventStatus::Cancelled ? 'Отменено для проверки' : null])->save();

        $this->actingAs($this->admin())
            ->from('/events/8')
            ->post('/events/8/status', ['status' => $to->value, 'comment' => 'Причина для проверки перехода'])
            ->assertRedirect('/events/8')
            ->assertSessionHas('error', __('messages.status_transition_invalid', ['from' => $from->label(), 'to' => $to->label()]));

        $this->assertSame($from, $event->fresh()->status);
    }

    /** Тест: 6. Перевод в «Завершено» до окончания мероприятия отклоняется */
    #[TestDox('6. Перевод в «Завершено» до окончания мероприятия отклоняется')]
    public function test_cannot_complete_before_end(): void
    {
        $this->actingAs($this->admin())
            ->post('/events/4/status', ['status' => 'completed'])
            ->assertSessionHas('error');

        $this->assertSame(EventStatus::Closed, Event::find(4)->status);

        $this->travelTo(Event::find(4)->ends_at->addMinute());
        $this->actingAs($this->admin())->post('/events/4/status', ['status' => 'completed'])->assertSessionHas('success');
        $this->assertSame(EventStatus::Completed, Event::find(4)->status);
    }

    /** Тест: 3. Обычный пользователь получает 403 при смене статуса */
    #[TestDox('3. Обычный пользователь получает 403 при смене статуса')]
    public function test_user_cannot_change_status(): void
    {
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())
            ->post('/events/1/status', ['status' => 'closed'])
            ->assertForbidden();
    }

    /** Тест: Открытая регистрация возвращается в черновик только без регистраций */
    #[TestDox('Открытая регистрация возвращается в черновик только без регистраций')]
    public function test_open_to_draft_requires_no_registrations(): void
    {
        $this->actingAs($this->admin())->post('/events/1/status', ['status' => 'draft'])->assertSessionHas('error');
        $this->actingAs($this->admin())->post('/events/8/status', ['status' => 'draft'])->assertSessionHas('success');
    }

    /** Тест: Повторное открытие регистрации требует продления периода */
    #[TestDox('Повторное открытие регистрации требует продления периода')]
    public function test_reopen_requires_extended_period(): void
    {
        $this->actingAs($this->admin())->post('/events/4/status', ['status' => 'open'])->assertSessionHas('error');

        Event::find(4)->forceFill(['registration_ends_at' => now()->addHours(10)])->save();
        $this->actingAs($this->admin())->post('/events/4/status', ['status' => 'open'])->assertSessionHas('success');
    }

    /** Тест: 18. Отмена мероприятия меняет статус всех регистраций и ставит письма в очередь */
    #[TestDox('18. Отмена мероприятия меняет статус всех регистраций и ставит письма в очередь')]
    public function test_cancel_event(): void
    {
        Queue::fake();
        $event = Event::find(3); // Эко-десант подтверждён (8), Зелёный патруль в листе ожидания (5)

        $this->actingAs($this->admin())
            ->post('/events/3/status', ['status' => 'cancelled', 'comment' => 'коротко'])
            ->assertSessionHasErrors('comment');

        $this->actingAs($this->admin())
            ->post('/events/3/status', ['status' => 'cancelled', 'comment' => 'Ремонт дорожного покрытия на улице'])
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertSame('Ремонт дорожного покрытия на улице', $event->cancel_reason);
        $this->assertSame(0, Registration::where('event_id', 3)->whereIn('status', RegistrationStatus::activeValues())->count());
        $this->assertSame(2, Registration::where('event_id', 3)->where('status', RegistrationStatus::CancelledByEvent->value)->count());

        Queue::assertPushed(SendQueuedMailable::class, 8 + 5);
        Queue::assertPushed(SendQueuedMailable::class, fn ($job) => $job->mailable instanceof EventCancelledMail
            && $job->mailable->hasTo('user13@ecocity.wsk'));
        $this->assertSame(1, User::where('email', 'user01@ecocity.wsk')->first()->notifications()->where('data->event', 'event.cancelled')->count());
    }

    /** Тест: Смена статуса записывается в историю с автором и в журнал аудита */
    #[TestDox('Смена статуса записывается в историю с автором и в журнал аудита')]
    public function test_history_and_audit(): void
    {
        $this->actingAs($this->admin())->post('/events/1/status', ['status' => 'closed', 'comment' => 'Досрочно']);

        $this->assertDatabaseHas('event_status_histories', ['event_id' => 1, 'from_status' => 'open', 'to_status' => 'closed', 'user_id' => $this->admin()->id, 'comment' => 'Досрочно']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'event.status_changed', 'subject_type' => 'event', 'subject_id' => 1, 'user_id' => $this->admin()->id]);
        $this->actingAs($this->admin())->get('/events/1')->assertSee('История статусов')->assertSee('Досрочно');
    }

    /** Тест: 20. events:close-registrations закрывает регистрацию и переводит лист ожидания в «истёк»; повторный запуск ничего не меняет */
    #[TestDox('20. events:close-registrations закрывает регистрацию и переводит лист ожидания в «истёк»; повторный запуск ничего не меняет')]
    public function test_close_registrations_command(): void
    {
        $this->travelTo(Event::find(3)->registration_ends_at->addMinute());

        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 3') // мероприятия 1, 2, 3
            ->assertSuccessful();

        $this->assertSame(EventStatus::Closed, Event::find(3)->status);
        $this->assertSame(EventStatus::Open, Event::find(8)->status);
        $this->assertSame(RegistrationStatus::WaitlistExpired, Registration::where('event_id', 3)->whereHas('team', fn ($q) => $q->where('name', 'Зелёный патруль'))->first()->status);
        $this->assertDatabaseHas('event_status_histories', ['event_id' => 3, 'to_status' => 'closed', 'user_id' => null]);
        $this->assertSame(1, User::where('email', 'user01@ecocity.wsk')->first()->notifications()->where('data->event', 'registration.waitlist_expired')->count());

        $histories = \App\Models\EventStatusHistory::count();
        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 0')->assertSuccessful();
        $this->assertSame($histories, \App\Models\EventStatusHistory::count());
    }
}
