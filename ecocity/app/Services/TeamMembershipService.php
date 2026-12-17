<?php

namespace App\Services;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use App\Enums\MembershipEndReason; // MembershipEndReason — причина выхода участника из команды (сам вышел, исключён, заблокирован, команда расформирована)
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\TeamMember; // TeamMember — модель членства пользователя в команде, таблица team_members
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Database\QueryException; // QueryException — ошибка SQL-запроса
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Validation\ValidationException; // ValidationException — ошибка валидации с сообщениями для полей

/**
 * Бизнес-логика команд: создание, заявки, вступление, выход, исключение,
 * передача капитанства, расформирование. Все изменения состава проходят
 * через changeRoster() — единую точку с блокировкой команды.
 */
class TeamMembershipService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
        private RosterSyncService $roster,
    ) {}

    /* ------------------------------------------------------------------
     | Команда
     * ------------------------------------------------------------------ */

    /** Создаёт команду, создатель становится капитаном. */
    public function createTeam(User $user, string $name, ?string $description): Team
    {
        $this->ensureCanJoinAnyTeam($user);

        return $this->guardUniqueName(fn () => DB::transaction(function () use ($user, $name, $description) {
            // блокировка пользователя: две вкладки не создадут две команды
            User::whereKey($user->id)->lockForUpdate()->first();
            $this->ensureCanJoinAnyTeam($user->fresh());

            $team = Team::create(['name' => Team::normalizeName($name), 'description' => $description]);
            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
                'is_captain' => true,
                'joined_at' => now(),
            ]);

            $this->annulOtherRequests($user, null);
            $this->audit->log('team.created', $team, [], ['name' => $team->name, 'captain_id' => $user->id], $user);

            return $team;
        }));
    }

    /** Меняет название и описание команды (проверка уникальности названия). */
    public function updateTeam(Team $team, string $name, ?string $description): Team
    {
        return $this->guardUniqueName(fn () => DB::transaction(function () use ($team, $name, $description) {
            $team->fill(['name' => Team::normalizeName($name), 'description' => $description]);
            [$old, $new] = $this->audit->diff($team);
            if ($new !== []) {
                $team->save();
                $this->audit->log('team.updated', $team, $old, $new);
            }

            return $team;
        }));
    }

    /* ------------------------------------------------------------------
     | Заявки на вступление
     * ------------------------------------------------------------------ */

    /** Подаёт заявку в команду (повторно — не раньше чем через 24 часа после отклонения). */
    public function apply(User $user, Team $team, ?string $message): JoinRequest
    {
        return DB::transaction(function () use ($user, $team, $message) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $this->ensureCanJoinAnyTeam($user);
            $this->ensureTeamActive($team);
            $this->ensureTeamNotFull($team);

            $pending = JoinRequest::where('user_id', $user->id)->where('team_id', $team->id)
                ->where('status', JoinRequestStatus::Pending->value)->exists();
            if ($pending) {
                throw new BusinessRuleException(__('messages.request_pending_exists', ['team' => $team->name]));
            }

            $lastRejected = JoinRequest::where('user_id', $user->id)->where('team_id', $team->id)
                ->where('status', JoinRequestStatus::Rejected->value)
                ->latest('decided_at')->first();
            if ($lastRejected?->decided_at) {
                $allowedAt = $lastRejected->decided_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                if ($allowedAt->isFuture()) {
                    throw new BusinessRuleException(__('messages.reapply_cooldown', [
                        'team' => $team->name,
                        'datetime' => Fmt::dt($allowedAt),
                    ]));
                }
            }

            $request = JoinRequest::create(['team_id' => $team->id, 'user_id' => $user->id, 'message' => $message]);

            $this->notifier->send($team->captainMembership?->user, 'join_request.created',
                'Новая заявка на вступление в команду «'.$team->name.'» от пользователя '.$user->name.'.',
                route('teams.show', $team, absolute: false));
            $this->audit->log('join_request.created', $request, [], ['team_id' => $team->id], $user);

            return $request;
        });
    }

    /** Отзывает заявку пользователя. */
    public function withdraw(JoinRequest $request, User $user): void
    {
        DB::transaction(function () use ($request, $user) {
            $request = JoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($request);
            $this->setRequestStatus($request, JoinRequestStatus::Withdrawn, $user);
            $this->audit->log('join_request.withdrawn', $request, ['status' => 'pending'], ['status' => 'withdrawn'], $user);
        });
    }

    /** Одобряет заявку: проверки, добавление участника, синхронизация регистраций. */
    public function approve(JoinRequest $request, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $request = JoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($request);
            $applicant = User::whereKey($request->user_id)->lockForUpdate()->firstOrFail();
            $team = $request->team;
            // правила членства проверяются до проверок регистраций на мероприятия
            $this->ensureCanJoinAnyTeam($applicant);
            $this->ensureTeamActive($team);

            $this->changeRoster($team, +1, function (Team $team) use ($applicant) {
                $this->ensureCanJoinAnyTeam($applicant);
                $this->ensureTeamActive($team);
                // лимит проверяется повторно в момент одобрения
                $this->ensureTeamNotFull($team);
                $this->addMember($team, $applicant);
            });

            $request->captain_comment = $comment;
            $this->setRequestStatus($request, JoinRequestStatus::Approved, $captain);
            $this->annulOtherRequests($applicant, $request->id);

            $this->notifier->send($applicant, 'join_request.approved',
                'Ваша заявка в команду «'.$team->name.'» одобрена. Добро пожаловать!',
                route('teams.show', $team, absolute: false));
            $this->audit->log('team.member_joined', $team, [], ['user_id' => $applicant->id, 'via' => 'join_request', 'request_id' => $request->id], $captain);
        });
    }

    /** Отклоняет заявку и уведомляет пользователя. */
    public function reject(JoinRequest $request, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $request = JoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($request);
            $request->captain_comment = $comment;
            $this->setRequestStatus($request, JoinRequestStatus::Rejected, $captain);

            $text = 'Ваша заявка в команду «'.$request->team->name.'» отклонена.'.($comment ? ' Комментарий капитана: '.$comment : '');
            $this->notifier->send($request->user, 'join_request.rejected', $text, route('teams.show', $request->team_id, absolute: false));
            $this->audit->log('join_request.rejected', $request, ['status' => 'pending'], ['status' => 'rejected', 'comment' => $comment], $captain);
        });
    }

    /* ------------------------------------------------------------------
     | Состав
     * ------------------------------------------------------------------ */

    /**
     * Вступление по приглашению (вызывается InviteService внутри его транзакции).
     */
    public function joinByInvite(Team $team, User $user): void
    {
        $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $this->ensureCanJoinAnyTeam($user);
        $this->ensureTeamActive($team);

        $this->changeRoster($team, +1, function (Team $team) use ($user) {
            $this->ensureCanJoinAnyTeam($user);
            $this->ensureTeamActive($team);
            $this->ensureTeamNotFull($team);
            $this->addMember($team, $user);
        });

        $this->annulOtherRequests($user, null);
        $this->audit->log('team.member_joined', $team, [], ['user_id' => $user->id, 'via' => 'invite'], $user);
    }

    /**
     * Выход из команды. Капитан с другими участниками выйти не может,
     * единственный участник — команда расформировывается.
     *
     * @return bool true, если команда расформирована
     */
    public function leave(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $membership = TeamMember::where('user_id', $user->id)->whereNull('left_at')->lockForUpdate()->first();
            if ($membership === null) {
                throw new BusinessRuleException(__('messages.not_team_member'));
            }
            $team = $membership->team;

            $others = $team->members()->where('user_id', '!=', $user->id)->count();
            if ($membership->is_captain && $others > 0) {
                throw new BusinessRuleException(__('messages.captain_cannot_leave'));
            }

            if ($others === 0) {
                $this->disband($team, $user);

                return true;
            }

            $this->changeRoster($team, -1, fn () => $this->endMembership($membership, MembershipEndReason::Left));
            $this->audit->log('team.member_left', $team, [], ['user_id' => $user->id], $user);

            return false;
        });
    }

    /** Исключение капитаном или администратором */
    public function kick(Team $team, TeamMember $member, User $actor): void
    {
        DB::transaction(function () use ($team, $member, $actor) {
            $member = TeamMember::whereKey($member->id)->lockForUpdate()->firstOrFail();
            if ($member->team_id !== $team->id || ! $member->isActive()) {
                throw new BusinessRuleException(__('messages.not_team_member'));
            }
            if ($member->is_captain) {
                throw new BusinessRuleException(__('messages.captain_cannot_kick_self'));
            }

            $reason = $actor->isAdmin() ? MembershipEndReason::KickedByAdmin : MembershipEndReason::KickedByCaptain;
            $this->changeRoster($team, -1, fn () => $this->endMembership($member, $reason));

            $this->notifier->send($member->user, 'team.member_kicked',
                'Вы исключены из команды «'.$team->name.'» ('.mb_strtolower($reason->label()).').',
                route('teams.index', absolute: false));
            $this->audit->log('team.member_kicked', $team, [], ['user_id' => $member->user_id, 'reason' => $reason->value], $actor);
        });
    }

    /** Блокировка пользователя исключает его из команды (вызывается UserAdminService) */
    public function removeBlockedUser(User $user, User $admin): void
    {
        $membership = TeamMember::where('user_id', $user->id)->whereNull('left_at')->lockForUpdate()->first();
        if ($membership === null) {
            return;
        }
        $team = $membership->team;
        $others = $team->members()->where('user_id', '!=', $user->id)->count();

        if ($membership->is_captain && $others > 0) {
            throw new BusinessRuleException(__('messages.captain_block_has_members', ['team' => $team->name]));
        }

        if ($others === 0) {
            $this->disband($team, $admin, MembershipEndReason::Blocked);

            return;
        }

        $this->changeRoster($team, -1, fn () => $this->endMembership($membership, MembershipEndReason::Blocked));
        $this->audit->log('team.member_blocked', $team, [], ['user_id' => $user->id], $admin);
    }

    /** Передаёт капитанство другому участнику. */
    public function transferCaptaincy(Team $team, User $captain, int $newCaptainUserId): User
    {
        return DB::transaction(function () use ($team, $captain, $newCaptainUserId) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $current = TeamMember::where('team_id', $team->id)->where('user_id', $captain->id)
                ->whereNull('left_at')->where('is_captain', true)->lockForUpdate()->first();
            $next = TeamMember::where('team_id', $team->id)->where('user_id', $newCaptainUserId)
                ->whereNull('left_at')->lockForUpdate()->first();

            if ($current === null || $next === null || $next->id === $current->id) {
                throw new BusinessRuleException(__('messages.not_team_member'));
            }

            // сначала снимаем флаг: уникальный индекс допускает одного капитана
            $current->forceFill(['is_captain' => false])->save();
            $next->forceFill(['is_captain' => true])->save();

            $newCaptain = $next->user;
            $this->notifier->send($team->members()->with('user')->get()->pluck('user'), 'team.captain_transferred',
                'Права капитана команды «'.$team->name.'» переданы пользователю '.$newCaptain->name.'.',
                route('teams.show', $team, absolute: false));
            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $captain->id], ['captain_id' => $newCaptain->id], $captain);

            return $newCaptain;
        });
    }

    /**
     * Расформирование: членства закрываются, заявки аннулируются,
     * приглашения отзываются.
     */
    public function disband(Team $team, User $actor, MembershipEndReason $lastMemberReason = MembershipEndReason::TeamDisbanded): void
    {
        $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

        $this->beforeDisband($team);

        foreach ($team->members()->lockForUpdate()->get() as $member) {
            $this->endMembership($member, $member->user_id === $actor->id && $lastMemberReason !== MembershipEndReason::TeamDisbanded
                ? $lastMemberReason
                : MembershipEndReason::TeamDisbanded);
        }

        $pending = $team->joinRequests()->where('status', JoinRequestStatus::Pending->value)->with('user')->get();
        foreach ($pending as $request) {
            $this->setRequestStatus($request, JoinRequestStatus::Annulled, $actor);
            $this->notifier->send($request->user, 'join_request.annulled',
                'Ваша заявка в команду «'.$team->name.'» аннулирована: команда расформирована.');
        }

        $team->invites()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $team->disbanded_at = now();
        $team->save();

        $this->audit->log('team.disbanded', $team, [], ['name' => $team->name], $actor);
    }

    /* ------------------------------------------------------------------
     | Внутреннее
     * ------------------------------------------------------------------ */

    /**
     * Единая точка изменения состава: блокировка команды, проверки
     * регистраций на мероприятия, изменение и синхронизация снимков —
     * в одной транзакции.
     *
     * @param  callable(Team): void  $apply
     */
    protected function changeRoster(Team $team, int $delta, callable $apply): void
    {
        DB::transaction(function () use ($team, $delta, $apply) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            // проверки раздела 8.4 для всех действующих регистраций команды
            $registrations = $this->roster->guard($team, $delta);
            $apply($team);
            $this->roster->sync($team, $registrations, $delta);
        });
    }

    /** Перед расформированием отменяются действующие регистрации команды */
    protected function beforeDisband(Team $team): void
    {
        $this->roster->cancelForDisband($team);
    }

    /** Добавляет пользователя в команду. */
    private function addMember(Team $team, User $user): TeamMember
    {
        return TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);
    }

    /** Завершает членство (заполняет left_at и причину). */
    private function endMembership(TeamMember $member, MembershipEndReason $reason): void
    {
        $member->left_at = now();
        $member->end_reason = $reason;
        $member->is_captain = false;
        $member->save();
    }

    /** Вступление в любую команду аннулирует остальные заявки на рассмотрении */
    private function annulOtherRequests(User $user, ?int $exceptRequestId): void
    {
        $others = JoinRequest::with('team')
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->when($exceptRequestId, fn ($q) => $q->where('id', '!=', $exceptRequestId))
            ->lockForUpdate()
            ->get();

        foreach ($others as $request) {
            $this->setRequestStatus($request, JoinRequestStatus::Annulled, $user);
            $this->notifier->send($user, 'join_request.annulled',
                'Ваша заявка в команду «'.$request->team->name.'» аннулирована: вы вступили в другую команду.');
        }
    }

    /** Меняет статус заявки и запоминает, кто её рассмотрел. */
    private function setRequestStatus(JoinRequest $request, JoinRequestStatus $status, User $actor): void
    {
        $request->status = $status;
        $request->decided_at = now();
        $request->decided_by = $actor->id;
        $request->save();
    }

    /** Проверяет, что заявка ещё на рассмотрении. */
    private function ensurePending(JoinRequest $request): void
    {
        if ($request->status !== JoinRequestStatus::Pending) {
            throw new BusinessRuleException(__('messages.request_not_pending'));
        }
    }

    /** Проверяет, что пользователь не состоит в другой команде. */
    private function ensureCanJoinAnyTeam(User $user): void
    {
        if ($user->isAdmin()) {
            throw new BusinessRuleException(__('messages.admin_cannot_join'));
        }

        $current = TeamMember::with('team')->where('user_id', $user->id)->whereNull('left_at')->first();
        if ($current !== null) {
            throw new BusinessRuleException(__('messages.already_in_team', ['team' => $current->team->name]));
        }
    }

    /** Проверяет, что команда не расформирована. */
    private function ensureTeamActive(Team $team): void
    {
        if ($team->isDisbanded()) {
            throw new BusinessRuleException(__('messages.team_is_disbanded', ['team' => $team->name]));
        }
    }

    /** Проверяет, что в команде есть место. */
    private function ensureTeamNotFull(Team $team): void
    {
        $max = (int) config('ecocity.max_team_size');
        if ($team->members()->count() >= $max) {
            throw new BusinessRuleException(__('messages.team_full', ['team' => $team->name, 'max' => $max]));
        }
    }

    /**
     * Уникальность названия гарантирует индекс по генерируемому столбцу;
     * нарушение превращается в обычную ошибку поля формы.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function guardUniqueName(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062 && str_contains($e->getMessage(), 'active_name_key')) {
                throw ValidationException::withMessages(['name' => __('messages.team_name_taken')]);
            }
            throw $e;
        }
    }
}
