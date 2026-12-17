<?php

namespace Tests\Feature\Teams;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use App\Enums\MembershipEndReason; // MembershipEndReason — причина выхода участника из команды (сам вышел, исключён, заблокирован, команда расформирована)
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\TeamMember; // TeamMember — модель членства пользователя в команде, таблица team_members
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты состава команды и заявок. */
class TeamMembershipTest extends TestCase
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

    /** Тест: 14. Капитан не может покинуть команду с другими участниками */
    #[TestDox('14. Капитан не может покинуть команду с другими участниками')]
    public function test_captain_cannot_leave_team_with_members(): void
    {
        $team = $this->team('Листопад');

        $this->actingAs($this->user(21))
            ->from(route('teams.show', $team))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.show', $team))
            ->assertSessionHas('error', __('messages.captain_cannot_leave'));

        $this->assertTrue($this->user(21)->isCaptainOf($team));
        $this->assertSame(3, $team->members()->count());
    }

    /** Тест: 14. Единственный участник при выходе расформировывает команду */
    #[TestDox('14. Единственный участник при выходе расформировывает команду')]
    public function test_sole_member_leaving_disbands_team(): void
    {
        $team = $this->team('Одиночка');
        $applicant = User::factory()->create();
        $request = JoinRequest::create(['team_id' => $team->id, 'user_id' => $applicant->id]);

        $this->actingAs($this->user(26))
            ->post(route('teams.leave', $team))
            ->assertRedirect(route('teams.index'))
            ->assertSessionHas('success');

        $team->refresh();
        $this->assertNotNull($team->disbanded_at);
        $this->assertSame(0, $team->members()->count());
        $this->assertSame(JoinRequestStatus::Annulled, $request->fresh()->status);
        $this->assertSame(0, $team->invites()->whereNull('revoked_at')->count());
        // название расформированной команды снова свободно
        $this->actingAs($applicant)->post(route('teams.store'), ['name' => 'одиночка'])->assertSessionHasNoErrors();
    }

    /** Тест: 16. Вступление в команду аннулирует остальные заявки пользователя */
    #[TestDox('16. Вступление в команду аннулирует остальные заявки пользователя')]
    public function test_joining_annuls_other_requests(): void
    {
        $user = $this->user(28); // заявки в «Зелёный патруль» и «Эко-десант»
        $patrolRequest = JoinRequest::where('user_id', $user->id)->whereHas('team', fn ($q) => $q->where('name', 'Зелёный патруль'))->firstOrFail();
        $landingRequest = JoinRequest::where('user_id', $user->id)->whereHas('team', fn ($q) => $q->where('name', 'Эко-десант'))->firstOrFail();

        $this->actingAs($this->user(1))
            ->post(route('join-requests.approve', $patrolRequest), ['comment' => 'Добро пожаловать'])
            ->assertSessionHas('success');

        $this->assertSame(JoinRequestStatus::Approved, $patrolRequest->fresh()->status);
        $this->assertSame(JoinRequestStatus::Annulled, $landingRequest->fresh()->status);
        $this->assertTrue($user->fresh()->isMemberOf($this->team('Зелёный патруль')));
        $this->assertSame(1, $user->notifications()->where('data->event', 'join_request.annulled')->count());
    }

    /** Тест: Нельзя состоять в двух командах: одобрение заявки состоящего в команде отклоняется */
    #[TestDox('Нельзя состоять в двух командах: одобрение заявки состоящего в команде отклоняется')]
    public function test_cannot_approve_member_of_other_team(): void
    {
        $team = $this->team('Листопад');
        $request = JoinRequest::create(['team_id' => $team->id, 'user_id' => $this->user(2)->id]);

        $this->actingAs($this->user(21))
            ->post(route('join-requests.approve', $request))
            ->assertSessionHas('error', 'Вы уже состоите в команде «Зелёный патруль». Чтобы вступить в другую команду, сначала покиньте текущую.');

        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
    }

    /** Тест: Повторная заявка после отклонения доступна через 24 часа */
    #[TestDox('Повторная заявка после отклонения доступна через 24 часа')]
    public function test_reapply_cooldown(): void
    {
        $team = $this->team('Чистый берег');

        $this->actingAs($this->user(29))
            ->post(route('join-requests.store', $team))
            ->assertSessionHas('error');
        $this->assertSame(0, JoinRequest::where('user_id', $this->user(29)->id)->where('status', 'pending')->count());

        $this->travel(23)->hours();
        $this->actingAs($this->user(29))->post(route('join-requests.store', $team))->assertSessionHas('success');
    }

    /** Тест: Повторная заявка в ту же команду, пока первая на рассмотрении, отклоняется */
    #[TestDox('Повторная заявка в ту же команду, пока первая на рассмотрении, отклоняется')]
    public function test_duplicate_pending_request(): void
    {
        $team = $this->team('Листопад');

        $this->actingAs($this->user(27))
            ->post(route('join-requests.store', $team))
            ->assertSessionHas('error', 'Ваша заявка в команду «Листопад» уже на рассмотрении.');
    }

    /** Тест: Капитан исключает участника, история членства сохраняется */
    #[TestDox('Капитан исключает участника, история членства сохраняется')]
    public function test_captain_kicks_member(): void
    {
        $team = $this->team('Эко-десант');
        $member = TeamMember::where('team_id', $team->id)->where('user_id', $this->user(20)->id)->firstOrFail();

        $this->actingAs($this->user(13))
            ->delete(route('teams.members.destroy', [$team, $member]))
            ->assertSessionHas('success');

        $member->refresh();
        $this->assertNotNull($member->left_at);
        $this->assertSame(MembershipEndReason::KickedByCaptain, $member->end_reason);
        $this->assertSame(7, $team->members()->count());
        $this->assertSame(1, $this->user(20)->notifications()->where('data->event', 'team.member_kicked')->count());
    }

    /** Тест: Обычный участник не может исключать и видеть блок управления */
    #[TestDox('Обычный участник не может исключать и видеть блок управления')]
    public function test_member_cannot_manage(): void
    {
        $team = $this->team('Листопад');
        $member = TeamMember::where('team_id', $team->id)->where('user_id', $this->user(23)->id)->firstOrFail();

        $this->actingAs($this->user(22))->delete(route('teams.members.destroy', [$team, $member]))->assertForbidden();
        $this->actingAs($this->user(22))->post(route('invites.store', $team))->assertForbidden();
        $this->actingAs($this->user(22))->get(route('teams.show', $team))->assertOk()->assertDontSee('Заявки на вступление');
    }

    /** Тест: Передача капитанства требует пароль */
    #[TestDox('Передача капитанства требует пароль')]
    public function test_transfer_captaincy(): void
    {
        $team = $this->team('Листопад');
        $next = $this->user(22);

        $this->actingAs($this->user(21))
            ->post(route('teams.captain', $team), ['user_id' => $next->id, 'password' => 'wrong-pass1'])
            ->assertSessionHasErrors('password');

        $this->actingAs($this->user(21))
            ->post(route('teams.captain', $team), ['user_id' => $next->id, 'password' => 'userpass1'])
            ->assertSessionHas('success');

        $this->assertTrue($next->fresh()->isCaptainOf($team));
        $this->assertFalse($this->user(21)->isCaptainOf($team));
    }

    /** Тест: Название команды уникально без учёта регистра и пробелов */
    #[TestDox('Название команды уникально без учёта регистра и пробелов')]
    public function test_team_name_unique(): void
    {
        $this->actingAs($this->user(28))
            ->post(route('teams.store'), ['name' => '  ЗЕЛЁНЫЙ   патруль '])
            ->assertSessionHasErrors(['name' => 'Команда с таким названием уже существует.']);

        $this->actingAs($this->user(28))
            ->post(route('teams.store'), ['name' => 'Новые  лица'])
            ->assertRedirect();
        $this->assertDatabaseHas('teams', ['name' => 'Новые лица']);
        // создание команды аннулирует заявки создателя
        $this->assertSame(0, JoinRequest::where('user_id', $this->user(28)->id)->where('status', 'pending')->count());
    }

    /** Тест: В команде не больше max_team_size участников */
    #[TestDox('В команде не больше max_team_size участников')]
    public function test_team_size_limit(): void
    {
        config(['ecocity.max_team_size' => 3]);
        $team = $this->team('Листопад');

        $this->actingAs($this->user(28))
            ->post(route('join-requests.store', $team))
            ->assertSessionHas('error', __('messages.team_full', ['team' => 'Листопад', 'max' => 3]));
    }

    /** Тест: Администратор не может создать команду или вступить в неё */
    #[TestDox('Администратор не может создать команду или вступить в неё')]
    public function test_admin_cannot_join(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->first();

        $this->actingAs($admin)->get(route('teams.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('join-requests.store', $this->team('Листопад')))->assertForbidden();
    }

    /** Тест: Расформированная команда для пользователя — 404, для администратора видна */
    #[TestDox('Расформированная команда для пользователя — 404, для администратора видна')]
    public function test_disbanded_team_visibility(): void
    {
        $team = $this->team('Старая гвардия');

        $this->actingAs($this->user(1))->get(route('teams.show', $team))->assertNotFound();
        $this->actingAs(User::where('email', 'admin@ecocity.wsk')->first())
            ->get(route('teams.show', $team))->assertOk()->assertSee('История членства');
    }
}
