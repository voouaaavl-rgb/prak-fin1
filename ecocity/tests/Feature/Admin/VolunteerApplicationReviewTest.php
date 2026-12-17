<?php

namespace Tests\Feature\Admin;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use App\Enums\VolunteerApplicationStatus; // VolunteerApplicationStatus — статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена
use App\Mail\ApplicationRejectedMail; // ApplicationRejectedMail — письмо заявителю об отклонении заявки волонтёра
use App\Mail\TemporaryPasswordMail; // TemporaryPasswordMail — временный пароль после одобрения заявки волонтёра
use App\Models\AuditLog; // AuditLog — запись журнала аудита
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\User; // User — модель пользователя, таблица users
use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use Illuminate\Support\Facades\Mail; // Mail — отправка писем
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты рассмотрения заявок волонтёров. */
class VolunteerApplicationReviewTest extends TestCase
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

    /** Заявка на рассмотрении. */
    private function pending(string $name): VolunteerApplication
    {
        return VolunteerApplication::where('full_name', $name)->firstOrFail();
    }

    /** Тест: 17. Одобрение создаёт пользователя, отправляет письмо и создаёт заявку в существующую команду */
    #[TestDox('17. Одобрение создаёт пользователя, отправляет письмо и создаёт заявку в существующую команду')]
    public function test_approve_creates_user_mail_and_join_request(): void
    {
        Mail::fake();
        $application = $this->pending('Ержан Сапаров'); // в составе команды «Листопад»
        $captain = User::where('email', 'user21@ecocity.wsk')->firstOrFail();
        $before = $captain->notifications()->count();

        $this->actingAs($this->admin())
            ->post(route('applications.approve', $application))
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHas('info');

        $user = User::where('email', 'erzhan.saparov@example.com')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame(VolunteerApplicationStatus::Approved, $application->fresh()->status);
        $this->assertSame($user->id, $application->fresh()->user_id);

        $request = JoinRequest::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Листопад', $request->team->name);
        $this->assertSame(JoinRequestStatus::Pending, $request->status);
        $this->assertSame($before + 1, $captain->notifications()->count());

        $sentPassword = null;
        Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use ($user, &$sentPassword) {
            $sentPassword = $mail->temporaryPassword;

            return $mail->hasTo($user->email)
                && strlen($mail->temporaryPassword) === 12
                && password_verify($mail->temporaryPassword, $user->password);
        });
        // временный пароль нигде не сохраняется в открытом виде
        $this->assertFalse(AuditLog::where('new_values', 'like', '%'.$sentPassword.'%')->exists());
        $this->assertFalse(VolunteerApplication::where('comment', 'like', '%'.$sentPassword.'%')->exists());
    }

    /** Тест: Команда не найдена — администратор видит предупреждение */
    #[TestDox('Команда не найдена — администратор видит предупреждение')]
    public function test_approve_with_unknown_team_shows_warning(): void
    {
        Mail::fake();
        $application = $this->pending('Алина Цой'); // «Новые лица» не существует

        $this->actingAs($this->admin())
            ->post(route('applications.approve', $application))
            ->assertSessionHas('warning');

        $this->assertSame(0, JoinRequest::whereHas('user', fn ($q) => $q->where('email', 'alina.tsoy@example.com'))->count());
    }

    /** Тест: Пользователь с таким email уже есть — одобрение отклоняется, заявка остаётся на рассмотрении */
    #[TestDox('Пользователь с таким email уже есть — одобрение отклоняется, заявка остаётся на рассмотрении')]
    public function test_approve_fails_when_email_taken(): void
    {
        Mail::fake();
        $application = $this->pending('Мария Иванова');
        User::factory()->create(['email' => 'maria.ivanova@example.com']);

        $this->actingAs($this->admin())
            ->from(route('applications.show', $application))
            ->post(route('applications.approve', $application))
            ->assertSessionHas('error', 'Пользователь с таким адресом электронной почты уже зарегистрирован.');

        $this->assertSame(VolunteerApplicationStatus::Pending, $application->fresh()->status);
        Mail::assertNothingSent();
    }

    /** Тест: Рассмотренную заявку нельзя рассмотреть повторно */
    #[TestDox('Рассмотренную заявку нельзя рассмотреть повторно')]
    public function test_cannot_review_twice(): void
    {
        Mail::fake();
        $application = $this->pending('Мария Иванова');
        $this->actingAs($this->admin())->post(route('applications.approve', $application));

        $this->actingAs($this->admin())
            ->post(route('applications.reject', $application), ['reason' => 'Повторное рассмотрение'])
            ->assertSessionHas('error', 'Заявка №'.$application->id.' уже рассмотрена.');
        $this->assertSame(VolunteerApplicationStatus::Approved, $application->fresh()->status);
    }

    /** Тест: Отклонение требует причину от 10 символов и отправляет письмо */
    #[TestDox('Отклонение требует причину от 10 символов и отправляет письмо')]
    public function test_reject(): void
    {
        Mail::fake();
        $application = $this->pending('Мария Иванова');

        $this->actingAs($this->admin())
            ->post(route('applications.reject', $application), ['reason' => 'коротко'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin())
            ->post(route('applications.reject', $application), ['reason' => 'Не удалось связаться по указанному телефону'])
            ->assertRedirect();

        $this->assertSame(VolunteerApplicationStatus::Rejected, $application->fresh()->status);
        Mail::assertSent(ApplicationRejectedMail::class, fn ($mail) => $mail->hasTo('maria.ivanova@example.com'));
    }

    /** Тест: Обычный пользователь получает 403 на /applications */
    #[TestDox('Обычный пользователь получает 403 на /applications')]
    public function test_user_gets_403(): void
    {
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())
            ->get('/applications')->assertForbidden();
    }

    /** Тест: Список по умолчанию — заявки на рассмотрении, старые первыми */
    #[TestDox('Список по умолчанию — заявки на рассмотрении, старые первыми')]
    public function test_index_defaults_to_pending_oldest_first(): void
    {
        $this->actingAs($this->admin())
            ->get('/applications')
            ->assertOk()
            ->assertSeeInOrder(['Мария Иванова', 'Ержан Сапаров', 'Алина Цой'])
            ->assertDontSee('Пётр Сидоров');
    }
}
