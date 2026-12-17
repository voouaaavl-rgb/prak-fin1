<?php

namespace Database\Seeders;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use App\Enums\MembershipEndReason; // MembershipEndReason — причина выхода участника из команды (сам вышел, исключён, заблокирован, команда расформирована)
use App\Models\Invite; // Invite — модель ссылки-приглашения в команду, таблица invites
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\TeamMember; // TeamMember — модель членства пользователя в команде, таблица team_members
use App\Models\User; // User — модель пользователя, таблица users
use Database\Seeders\Concerns\RelativeDates; // RelativeDates — даты демонстрационных данных относительно момента запуска сидера (D)
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными

/** Демонстрационные команды, участники, заявки и приглашения. */
class TeamSeeder extends Seeder
{
    use RelativeDates; // трейты: RelativeDates — относительные даты

    /** Создаёт команды и связи. */
    public function run(): void
    {
        $u = fn (int $n) => User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();

        // Зелёный патруль: user01–user05, user05 вступил в D−10, остальные — в D−40
        $patrol = $this->team('Зелёный патруль', 'Убираем парки и скверы по выходным. Берём с собой хорошее настроение и перчатки.', 40);
        foreach (range(1, 5) as $n) {
            $this->member($patrol, $u($n), $n === 1, $n === 5 ? 10 : 40);
        }

        // Чистый берег: user06–user12
        $shore = $this->team('Чистый берег', 'Команда, которая очищает берега Есиля и городских озёр от пластика.', 45);
        foreach (range(6, 12) as $n) {
            $this->member($shore, $u($n), $n === 6, 40);
        }

        // Эко-десант: user13–user20
        $landing = $this->team('Эко-десант', 'Быстро и слаженно наводим порядок там, где это нужнее всего.', 50);
        foreach (range(13, 20) as $n) {
            $this->member($landing, $u($n), $n === 13, 40);
        }

        // Листопад: user21–user23
        $leaf = $this->team('Листопад', 'Осенние и весенние субботники в скверах и дворах.', 35);
        foreach (range(21, 23) as $n) {
            $this->member($leaf, $u($n), $n === 21, 30);
        }

        // Городские садовники: user24–user25
        $gardeners = $this->team('Городские садовники', 'Сажаем деревья и цветы, ухаживаем за посадками.', 25);
        foreach (range(24, 25) as $n) {
            $this->member($gardeners, $u($n), $n === 24, 20);
        }

        // Одиночка: только капитан user26
        $solo = $this->team('Одиночка', 'Пока в команде один человек — присоединяйтесь!', 15);
        $this->member($solo, $u(26), true, 15);

        // Старая гвардия: расформирована в D−30, ранее в ней состоял user27
        $old = $this->team('Старая гвардия', 'Команда ветеранов первых субботников.', 70);
        $oldMember = $this->member($old, $u(27), true, 70);
        $oldMember->left_at = $this->daysAgo(30);
        $oldMember->end_reason = MembershipEndReason::TeamDisbanded;
        $oldMember->save();
        $old->disbanded_at = $this->daysAgo(30);
        $old->save();

        // Заявки на рассмотрении
        $this->request($leaf, $u(27), JoinRequestStatus::Pending, 1);
        $this->request($patrol, $u(28), JoinRequestStatus::Pending, 2);
        $this->request($landing, $u(28), JoinRequestStatus::Pending, 2);

        // Отклонённая заявка user29 → «Чистый берег» (D−2 ч), повторная подача ещё недоступна
        $rejected = $this->request($shore, $u(29), JoinRequestStatus::Rejected, 1);
        $rejected->decided_at = $this->hoursAgo(2);
        $rejected->decided_by = $u(6)->id;
        $rejected->captain_comment = 'Сейчас состав укомплектован, попробуйте позже.';
        $rejected->save();

        // Приглашения «Чистого берега»: активное и просроченное
        $captain = $u(6);
        $active = new Invite([
            'team_id' => $shore->id,
            'created_by' => $captain->id,
            'token_hash' => Invite::hashToken('TESTINVITE0000000000000000000000000000001'),
            'expires_at' => $this->d()->addHours(config('ecocity.invite_ttl_hours')),
            'max_uses' => config('ecocity.invite_max_uses'),
        ]);
        $active->created_at = $this->d();
        $active->save();

        $expired = new Invite([
            'team_id' => $shore->id,
            'created_by' => $captain->id,
            'token_hash' => Invite::hashToken('TESTINVITE0000000000000000000000000000002'),
            'expires_at' => $this->daysAgo(2),
            'max_uses' => config('ecocity.invite_max_uses'),
        ]);
        $expired->created_at = $this->daysAgo(5);
        $expired->save();
    }

    /** Создаёт команду. */
    private function team(string $name, string $description, int $daysAgo): Team
    {
        $team = new Team(['name' => $name, 'description' => $description]);
        $team->created_at = $this->daysAgo($daysAgo);
        $team->save();

        return $team;
    }

    /** Добавляет участника в команду. */
    private function member(Team $team, User $user, bool $captain, int $joinedDaysAgo): TeamMember
    {
        return TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'is_captain' => $captain,
            'joined_at' => $this->daysAgo($joinedDaysAgo),
        ]);
    }

    /** Создаёт заявку на вступление. */
    private function request(Team $team, User $user, JoinRequestStatus $status, int $daysAgo): JoinRequest
    {
        $request = new JoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
        $request->status = $status;
        $request->created_at = $this->daysAgo($daysAgo);
        $request->save();

        return $request;
    }
}
