<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\TeamMember; // TeamMember — модель членства пользователя в команде, таблица team_members
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты регистрации. */
class RegistrationTest extends TestCase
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

    /** Команда по названию. */
    private function team(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }

    /** Регистрация команды на мероприятие. */
    private function registration(int $eventId, string $team): ?Registration
    {
        return Registration::where('event_id', $eventId)->where('team_id', $this->team($team)->id)->latest('id')->first();
    }

    /** Новое мероприятие с открытой регистрацией */
    private function openEvent(int $max, int $daysAhead = 40, string $from = '10:00', string $to = '13:00'): Event
    {
        $start = now()->addDays($daysAhead)->setTimeFromTimeString($from);
        $event = new Event([
            'direction_id' => Event::find(1)->direction_id,
            'title' => 'Тестовая акция '.$daysAhead,
            'description' => str_repeat('Описание тестового мероприятия. ', 3),
            'starts_at' => $start,
            'ends_at' => $start->copy()->setTimeFromTimeString($to),
            'address' => 'г. Астана, тестовый адрес',
            'max_participants' => $max,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays($daysAhead - 1),
        ]);
        $event->status = EventStatus::Open;
        $event->save();

        return $event;
    }

    /** Тест: 7. При недостатке мест регистрация не подтверждается; места считаются по людям */
    #[TestDox('7. При недостатке мест регистрация не подтверждается; места считаются по людям')]
    public function test_not_enough_seats(): void
    {
        $event = Event::find(3); // лимит 10, занято 8 (Эко-десант)
        $this->assertSame(8, $event->occupiedSeats());

        // в «Листопаде» 3 человека, свободно 2
        $this->actingAs($this->user(21))
            ->post(route('registrations.store', $event))
            ->assertSessionHas('warning', __('messages.not_enough_seats', ['required' => 3, 'available' => 2]))
            ->assertSessionHas('offer_waitlist');
        $this->assertNull($this->registration(3, 'Листопад'));

        // «Городские садовники» — 2 человека, помещаются
        $this->actingAs($this->user(24))->post(route('registrations.store', $event))->assertSessionHas('success');
        $this->assertSame(RegistrationStatus::Confirmed, $this->registration(3, 'Городские садовники')->status);
        $this->assertSame(10, $event->fresh()->occupiedSeats());
    }

    /** Тест: Лист ожидания — отдельное действие, позиция показывается капитану */
    #[TestDox('Лист ожидания — отдельное действие, позиция показывается капитану')]
    public function test_join_waitlist(): void
    {
        $event = Event::find(3);

        $this->actingAs($this->user(21))
            ->post(route('registrations.waitlist', $event))
            ->assertSessionHas('success', __('messages.registration_waitlisted', ['team' => 'Листопад', 'position' => 2]));

        $this->actingAs($this->user(21))->get('/events/3')->assertSee('Позиция в листе ожидания');
    }

    /** Тест: 8. Регистрация на пересекающиеся по времени мероприятия отклоняется */
    #[TestDox('8. Регистрация на пересекающиеся по времени мероприятия отклоняется')]
    public function test_time_overlap(): void
    {
        // «Зелёный патруль» на мероприятии 1 (10:00–14:00), мероприятие 2 — 13:00–17:00 того же дня
        $this->actingAs($this->user(1))
            ->post(route('registrations.store', Event::find(2)))
            ->assertSessionHas('error', __('messages.time_overlap', ['team' => 'Зелёный патруль', 'event' => 'Субботник в Центральном парке']));
        $this->assertNull($this->registration(2, 'Зелёный патруль'));
    }

    /** Тест: 9. Регистрация команды меньше min_team_size отклоняется */
    #[TestDox('9. Регистрация команды меньше min_team_size отклоняется')]
    public function test_team_too_small(): void
    {
        $this->actingAs($this->user(26)) // «Одиночка»
            ->post(route('registrations.store', Event::find(1)))
            ->assertSessionHas('error', __('messages.team_too_small', ['min' => 2]));
    }

    /** Тест: 10. После окончания периода регистрация отклоняется при статусе «Регистрация открыта» */
    #[TestDox('10. После окончания периода регистрация отклоняется при статусе «Регистрация открыта»')]
    public function test_registration_after_period_without_scheduler(): void
    {
        $event = Event::find(1);
        $this->travelTo($event->registration_ends_at->addMinute());
        $this->assertSame(EventStatus::Open, $event->fresh()->status);

        $this->actingAs($this->user(21))
            ->post(route('registrations.store', $event))
            ->assertSessionHas('error', __('messages.registration_closed', ['event' => $event->title]));
        $this->assertNull($this->registration(1, 'Листопад'));
    }

    /** Тест: Регистрация до начала периода отклоняется; повторная регистрация команды отклоняется */
    #[TestDox('Регистрация до начала периода отклоняется; повторная регистрация команды отклоняется')]
    public function test_not_started_and_duplicate(): void
    {
        $this->actingAs($this->user(21))
            ->post(route('registrations.store', Event::find(8)))
            ->assertSessionHas('error');

        $this->actingAs($this->user(1))
            ->post(route('registrations.store', Event::find(1)))
            ->assertSessionHas('error', __('messages.already_registered', ['team' => 'Зелёный патруль']));
    }

    /** Тест: 11. Отмена регистрации подтверждает подходящие команды из листа ожидания, неподходящие сохраняют позицию */
    #[TestDox('11. Отмена регистрации подтверждает подходящие команды из листа ожидания, неподходящие сохраняют позицию')]
    public function test_cancel_processes_waitlist_fifo(): void
    {
        $event = $this->openEvent(12);
        // Чистый берег (7) подтверждён, свободно 5
        $this->actingAs($this->user(6))->post(route('registrations.store', $event))->assertSessionHas('success');
        // очередь: Эко-десант (8), Листопад (3), Городские садовники (2)
        $this->actingAs($this->user(13))->post(route('registrations.waitlist', $event))->assertSessionHas('success');
        $this->travel(1)->seconds();
        $this->actingAs($this->user(21))->post(route('registrations.store', $event))->assertSessionHas('success'); // 3 ≤ 5 — сразу подтверждена
        $this->actingAs($this->user(24))->post(route('registrations.store', $event))->assertSessionHas('success'); // 2 ≤ 2
        $this->assertSame(12, $event->fresh()->occupiedSeats());
        $this->actingAs($this->user(1))->post(route('registrations.waitlist', $event))->assertSessionHas('success'); // Зелёный патруль (5)

        // Садовники (2) отменяют: свободно 2 — Эко-десант (8) и Патруль (5) не помещаются
        $this->actingAs($this->user(24))->delete(route('registrations.destroy', $this->registration($event->id, 'Городские садовники')));
        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event->id, 'Эко-десант')->status);
        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event->id, 'Зелёный патруль')->status);

        // Чистый берег (7) отменяет: свободно 9 — Эко-десант (8, первый в очереди) подтверждается,
        // Зелёный патруль (5) не помещается в оставшееся 1 место и сохраняет позицию
        $this->actingAs($this->user(6))->delete(route('registrations.destroy', $this->registration($event->id, 'Чистый берег')));
        $landing = $this->registration($event->id, 'Эко-десант');
        $this->assertSame(RegistrationStatus::Confirmed, $landing->status);
        $this->assertSame(8, $landing->members()->count());
        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event->id, 'Зелёный патруль')->status);
        $this->assertSame(11, $event->fresh()->occupiedSeats());
        $this->assertSame(1, $this->user(14)->notifications()->where('data->event', 'registration.confirmed')->count());
    }

    /** Тест: 11. Команда, которая не помещается, пропускается — подтверждается следующая */
    #[TestDox('11. Команда, которая не помещается, пропускается — подтверждается следующая')]
    public function test_waitlist_skips_team_that_does_not_fit(): void
    {
        $event = $this->openEvent(10);
        $this->actingAs($this->user(13))->post(route('registrations.store', $event)); // Эко-десант 8 → свободно 2
        $this->actingAs($this->user(1))->post(route('registrations.waitlist', $event)); // Патруль 5 — первый
        $this->travel(1)->seconds();
        $this->actingAs($this->user(21))->post(route('registrations.waitlist', $event)); // Листопад 3 — второй

        // администратор исключает команду из 2 человек? — нет: увеличиваем лимит на 2 → свободно 4
        $admin = User::where('email', 'admin@ecocity.wsk')->first();
        $this->actingAs($admin)->put('/events/'.$event->id, [
            'title' => $event->title, 'direction_id' => $event->direction_id, 'description' => $event->description,
            'starts_at' => \App\Support\Fmt::input($event->starts_at), 'ends_at' => \App\Support\Fmt::input($event->ends_at),
            'address' => $event->address, 'max_participants' => 12,
            'registration_starts_at' => \App\Support\Fmt::input($event->registration_starts_at),
            'registration_ends_at' => \App\Support\Fmt::input($event->registration_ends_at),
            'version' => $event->fresh()->version,
        ])->assertSessionHasNoErrors();

        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event->id, 'Зелёный патруль')->status);
        $this->assertSame(RegistrationStatus::Confirmed, $this->registration($event->id, 'Листопад')->status);
    }

    /** Тест: 12. Одобрение заявки, превышающее лимит мероприятия, блокируется, и ничего не изменяется */
    #[TestDox('12. Одобрение заявки, превышающее лимит мероприятия, блокируется, и ничего не изменяется')]
    public function test_roster_growth_over_event_limit_rolls_back(): void
    {
        $event = Event::find(3); // лимит 10, Эко-десант (8) подтверждён
        $event->forceFill(['max_participants' => 8])->save();
        $applicant = $this->user(28);
        $request = JoinRequest::where('user_id', $applicant->id)->where('team_id', $this->team('Эко-десант')->id)->firstOrFail();
        $otherRequest = JoinRequest::where('user_id', $applicant->id)->where('team_id', $this->team('Зелёный патруль')->id)->firstOrFail();

        $this->actingAs($this->user(13))
            ->post(route('join-requests.approve', $request))
            ->assertSessionHas('error', __('messages.roster_no_seats', ['event' => $event->title, 'available' => 0, 'required' => 1]));

        // откат: заявки на рассмотрении, состав и снимок прежние, уведомлений нет
        $this->assertSame('pending', $request->fresh()->status->value);
        $this->assertSame('pending', $otherRequest->fresh()->status->value);
        $this->assertNull($applicant->fresh()->membership);
        $this->assertSame(8, $this->registration(3, 'Эко-десант')->members()->count());
        $this->assertSame(0, $applicant->notifications()->count());
    }

    /** Тест: Одобрение заявки при открытой регистрации обновляет снимок и занятые места */
    #[TestDox('Одобрение заявки при открытой регистрации обновляет снимок и занятые места')]
    public function test_roster_growth_syncs_snapshot(): void
    {
        // Эко-десант подтверждён на мероприятиях 2 (8/15) и 3 (8/10), заявка user28 на рассмотрении
        $request = JoinRequest::where('user_id', $this->user(28)->id)->where('team_id', $this->team('Эко-десант')->id)->firstOrFail();

        $this->actingAs($this->user(13))->post(route('join-requests.approve', $request))->assertSessionHas('success');

        $this->assertSame(9, $this->registration(2, 'Эко-десант')->members()->count());
        $this->assertSame(9, $this->registration(3, 'Эко-десант')->team_size);
        $this->assertSame(9, Event::find(2)->occupiedSeats());
        $this->assertSame(9, Event::find(3)->occupiedSeats());
        // снимок завершённого мероприятия 5 не меняется
        $this->assertSame(8, $this->registration(5, 'Эко-десант')->members()->count());
    }

    /** Тест: 13. Выход участника из команды, зарегистрированной на мероприятие с закрытой регистрацией, блокируется */
    #[TestDox('13. Выход участника из команды, зарегистрированной на мероприятие с закрытой регистрацией, блокируется')]
    public function test_leave_blocked_when_registration_closed(): void
    {
        // Листопад подтверждён на мероприятии 4 (регистрация закрыта)
        $this->actingAs($this->user(22))
            ->post(route('teams.leave', $this->team('Листопад')))
            ->assertSessionHas('error', __('messages.roster_registration_closed', ['event' => 'Высадка деревьев в сквере Победы']));

        $this->assertTrue($this->user(22)->isMemberOf($this->team('Листопад')));
        $this->assertSame(3, $this->registration(4, 'Листопад')->members()->count());
    }

    /** Тест: Уменьшение состава ниже min_team_size при подтверждённой регистрации блокируется */
    #[TestDox('Уменьшение состава ниже min_team_size при подтверждённой регистрации блокируется')]
    public function test_shrink_below_min_blocked(): void
    {
        $gardeners = $this->team('Городские садовники'); // 2 человека
        $this->actingAs($this->user(24))->post(route('registrations.store', Event::find(1)))->assertSessionHas('success');
        $member = TeamMember::where('team_id', $gardeners->id)->where('user_id', $this->user(25)->id)->first();

        $this->actingAs($this->user(24))
            ->delete(route('teams.members.destroy', [$gardeners, $member]))
            ->assertSessionHas('error', __('messages.roster_too_small', ['event' => 'Субботник в Центральном парке', 'min' => 2]));
        $this->assertTrue($this->user(25)->isMemberOf($gardeners));
    }

    /** Тест: Выход участника при открытой регистрации: снимок обновляется, лист ожидания обрабатывается */
    #[TestDox('Выход участника при открытой регистрации: снимок обновляется, лист ожидания обрабатывается')]
    public function test_member_leaves_and_waitlist_processed(): void
    {
        $event = Event::find(3); // Эко-десант 8/10, Зелёный патруль (5) в очереди
        $this->actingAs($this->user(20))->post(route('teams.leave', $this->team('Эко-десант')))->assertSessionHas('success');
        $this->assertSame(7, $this->registration(3, 'Эко-десант')->members()->count());
        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration(3, 'Зелёный патруль')->status);

        $this->actingAs($this->user(19))->post(route('teams.leave', $this->team('Эко-десант')));
        $this->actingAs($this->user(18))->post(route('teams.leave', $this->team('Эко-десант')));
        // 5 + 5 = 10 — патруль помещается
        $this->assertSame(RegistrationStatus::Confirmed, $this->registration(3, 'Зелёный патруль')->status);
        $this->assertSame(10, $event->fresh()->occupiedSeats());
    }

    /** Тест: После закрытия регистрации снимок не меняется при изменении состава */
    #[TestDox('После закрытия регистрации снимок не меняется при изменении состава')]
    public function test_snapshot_fixed_after_close(): void
    {
        // мероприятие 5 завершено: снимок Зелёного патруля — 4 человека, в команде 5
        $this->assertSame(4, $this->registration(5, 'Зелёный патруль')->members()->count());
        $request = JoinRequest::where('user_id', $this->user(28)->id)->where('team_id', $this->team('Зелёный патруль')->id)->first();
        $this->actingAs($this->user(1))->post(route('join-requests.approve', $request))->assertSessionHas('success');
        $this->assertSame(4, $this->registration(5, 'Зелёный патруль')->members()->count());
    }

    /** Тест: Капитан не может отменить регистрацию при закрытой регистрации; администратор исключает с причиной */
    #[TestDox('Капитан не может отменить регистрацию при закрытой регистрации; администратор исключает с причиной')]
    public function test_cancel_closed_and_admin_exclude(): void
    {
        $registration = $this->registration(4, 'Листопад');
        $this->actingAs($this->user(21))->delete(route('registrations.destroy', $registration))->assertSessionHas('error');
        $this->actingAs($this->user(22))->delete(route('registrations.destroy', $registration))->assertForbidden();

        $admin = User::where('email', 'admin@ecocity.wsk')->first();
        $this->actingAs($admin)->post(route('registrations.exclude', $registration), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('registrations.exclude', $registration), ['reason' => 'Нарушение техники безопасности'])->assertSessionHas('success');

        $this->assertSame(RegistrationStatus::ExcludedByAdmin, $registration->fresh()->status);
        $this->assertSame(1, $this->user(23)->notifications()->where('data->event', 'registration.excluded')->count());
    }

    /** Тест: Расформирование команды отменяет её регистрации при открытой регистрации */
    #[TestDox('Расформирование команды отменяет её регистрации при открытой регистрации')]
    public function test_disband_cancels_registrations(): void
    {
        $event = $this->openEvent(20);
        $solo = $this->team('Одиночка');
        $user = User::factory()->create();
        TeamMember::create(['team_id' => $solo->id, 'user_id' => $user->id, 'is_captain' => false, 'joined_at' => now()]);
        $this->actingAs($this->user(26))->post(route('registrations.store', $event))->assertSessionHas('success');

        $this->actingAs($user)->post(route('teams.leave', $solo)); // запрещено: останется 1 < 2
        $this->assertTrue($user->fresh()->isMemberOf($solo));

        $this->actingAs($this->user(26))->delete(route('registrations.destroy', $this->registration($event->id, 'Одиночка')))->assertSessionHas('success');
        $this->actingAs($user)->post(route('teams.leave', $solo))->assertSessionHas('success');
        $this->actingAs($this->user(26))->post(route('teams.leave', $solo))->assertSessionHas('success');
        $this->assertNotNull($solo->fresh()->disbanded_at);
    }

    /** Тест: Страница мероприятия: капитан видит кнопку регистрации, участник — статус команды */
    #[TestDox('Страница мероприятия: капитан видит кнопку регистрации, участник — статус команды')]
    public function test_event_page_participation_block(): void
    {
        $this->get('/events/1')->assertSee('Войдите');
        $this->actingAs($this->user(21))->get('/events/2')->assertSee('Зарегистрировать команду');
        $this->actingAs($this->user(2))->get('/events/1')->assertSee('Вы входите в состав регистрации');
        $this->actingAs(User::where('email', 'admin@ecocity.wsk')->first())->get('/events/1')
            ->assertSee('Все регистрации')->assertSee('Исключить');
    }
}
