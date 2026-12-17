<?php

namespace Tests\Feature\Teams;

use App\Models\Invite;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class InviteTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIVE = 'TESTINVITE0000000000000000000000000000001';

    private const EXPIRED = 'TESTINVITE0000000000000000000000000000002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    #[TestDox('15. Просроченное приглашение не работает')]
    public function test_expired_invite_does_not_work(): void
    {
        $this->get('/invite/'.self::EXPIRED)->assertNotFound()->assertSee('Ссылка-приглашение недействительна');
        $this->actingAs($this->user(28))->post('/invite/'.self::EXPIRED)->assertNotFound();
        $this->assertFalse($this->user(28)->isMemberOf(Team::where('name', 'Чистый берег')->first()));
    }

    #[TestDox('15. Исчерпанное приглашение не работает')]
    public function test_exhausted_invite_does_not_work(): void
    {
        Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->update(['uses' => 5]);

        $this->get('/invite/'.self::ACTIVE)->assertNotFound();
        $this->actingAs($this->user(28))->post('/invite/'.self::ACTIVE)->assertNotFound();
    }

    #[TestDox('15. После регистрации по приглашению пользователь возвращается на страницу приглашения')]
    public function test_guest_returns_to_invite_after_registration(): void
    {
        $this->get('/invite/'.self::ACTIVE)->assertOk()->assertSee('Чистый берег');

        $this->post(route('register'), [
            'name' => 'Новый Волонтёр',
            'email' => 'new.volunteer@example.com',
            'phone' => '8 (707) 555-44-33',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(url('/invite/'.self::ACTIVE));

        $this->post('/invite/'.self::ACTIVE)->assertRedirect();
        $user = User::where('email', 'new.volunteer@example.com')->first();
        $this->assertTrue($user->isMemberOf(Team::where('name', 'Чистый берег')->first()));
        $this->assertSame(1, Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->value('uses'));
    }

    #[TestDox('Токен хранится только в виде хеша, ссылка показывается один раз')]
    public function test_invite_token_is_hashed(): void
    {
        $team = Team::where('name', 'Листопад')->first();

        $response = $this->actingAs($this->user(21))->post(route('invites.store', $team));
        $url = session('invite_url');
        $token = basename($url);

        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->assertDatabaseMissing('invites', ['token_hash' => $token]);
        $this->assertDatabaseHas('invites', ['token_hash' => hash('sha256', $token)]);
        $response->assertRedirect(route('teams.show', $team));

        // показывается на странице команды сразу после создания и больше никогда
        $this->get(route('teams.show', $team))->assertSee($token);
        $this->get(route('teams.show', $team))->assertDontSee($token);
    }

    #[TestDox('Отозванное приглашение не работает; администратору — 403')]
    public function test_revoked_and_admin(): void
    {
        $invite = Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->first();
        $this->actingAs(User::where('email', 'admin@ecocity.wsk')->first())->get('/invite/'.self::ACTIVE)->assertForbidden();

        $this->actingAs($this->user(6))->delete(route('invites.destroy', $invite))->assertSessionHas('success');
        $this->actingAs($this->user(28))->get('/invite/'.self::ACTIVE)->assertNotFound();
    }

    #[TestDox('Состоящий в другой команде не может вступить по приглашению')]
    public function test_member_of_other_team_cannot_accept(): void
    {
        $this->actingAs($this->user(1))
            ->from('/invite/'.self::ACTIVE)
            ->post('/invite/'.self::ACTIVE)
            ->assertSessionHas('error');

        // счётчик использований откатился вместе с транзакцией
        $this->assertSame(0, Invite::where('token_hash', Invite::hashToken(self::ACTIVE))->value('uses'));
    }
}
