<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\Invite; // Invite — модель ссылки-приглашения в команду, таблица invites
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)

/**
 * Приглашения в команду. В БД хранится только SHA-256 токена,
 * полная ссылка показывается капитану один раз — сразу после создания.
 */
class InviteService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private TeamMembershipService $membership,
        private AuditLogger $audit,
    ) {}

    /** @return array{invite: Invite, token: string} */
    public function create(Team $team, User $captain): array
    {
        // 48 символов из криптографически стойкого random_bytes()
        $token = Str::random(48);

        $invite = Invite::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => Invite::hashToken($token),
            'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours')),
            'max_uses' => (int) config('ecocity.invite_max_uses'),
        ]);

        $this->audit->log('invite.created', $invite, [], [
            'team_id' => $team->id,
            'expires_at' => $invite->expires_at,
            'max_uses' => $invite->max_uses,
        ], $captain);

        return ['invite' => $invite, 'token' => $token];
    }

    /** Отзывает приглашение. */
    public function revoke(Invite $invite, User $captain): void
    {
        if ($invite->revoked_at === null) {
            $invite->revoked_at = now();
            $invite->save();
            $this->audit->log('invite.revoked', $invite, [], ['team_id' => $invite->team_id], $captain);
        }
    }

    /** Действующее приглашение по токену или null (причина не раскрывается) */
    public function findUsable(string $token): ?Invite
    {
        if (strlen($token) < 40 || strlen($token) > 128) {
            return null;
        }

        return Invite::with('team')->usable()->where('token_hash', Invite::hashToken($token))->first();
    }

    /**
     * Вступление по приглашению. Счётчик использований увеличивается атомарным
     * UPDATE с условием uses < max_uses: при одновременных переходах лимит
     * не превышается. При нарушении правил членства транзакция откатывается.
     *
     * @throws BusinessRuleException
     */
    public function accept(string $token, User $user): Team
    {
        return DB::transaction(function () use ($token, $user) {
            $hash = Invite::hashToken($token);

            $affected = Invite::where('token_hash', $hash)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->whereColumn('uses', '<', 'max_uses')
                ->update(['uses' => DB::raw('uses + 1'), 'updated_at' => now()]);

            if ($affected !== 1) {
                throw new BusinessRuleException(__('messages.invite_invalid'));
            }

            $invite = Invite::with('team')->where('token_hash', $hash)->firstOrFail();
            $this->membership->joinByInvite($invite->team, $user);

            return $invite->team;
        });
    }
}
