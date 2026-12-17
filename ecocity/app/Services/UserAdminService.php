<?php

namespace App\Services;

use App\Enums\UserRole; // UserRole — роль пользователя: администратор или обычный пользователь (волонтёр)
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Phone; // Phone — нормализация телефонов Казахстана/России к виду +7XXXXXXXXXX
use Illuminate\Contracts\Pagination\LengthAwarePaginator; // LengthAwarePaginator — постраничный вывод с общим числом записей
use Illuminate\Database\Eloquent\Builder; // Builder — построитель запросов Eloquent
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/** Поиск, экспорт, блокировка и разблокировка пользователей. */
class UserAdminService
{
    public const PER_PAGE = 15;

    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private TeamMembershipService $membership,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    /** @param array<string, mixed> $filters */
    public function query(array $filters): Builder
    {
        $query = User::query()->with('membership.team');

        if ($q = trim((string) ($filters['q'] ?? ''))) {
            $term = '%'.addcslashes($q, '%_\\').'%';
            $digits = Phone::searchDigits($q);
            $query->where(function (Builder $w) use ($term, $digits) {
                $w->where('name', 'like', $term)->orWhere('email', 'like', $term);
                if ($digits !== null) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }

        match ($filters['team'] ?? null) {
            'with' => $query->whereHas('membership'),
            'without' => $query->whereDoesntHave('membership'),
            default => null,
        };

        match ($filters['status'] ?? null) {
            'active' => $query->where('is_blocked', false),
            'blocked' => $query->where('is_blocked', true),
            default => null,
        };

        match ($filters['sort'] ?? 'name') {
            '-name' => $query->orderByDesc('name'),
            'created' => $query->orderBy('created_at'),
            '-created' => $query->orderByDesc('created_at'),
            default => $query->orderBy('name'),
        };

        return $query->orderBy('id');
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Блокировка: пользователь исключается из команды по правилам выхода;
     * капитан команды с другими участниками не блокируется до передачи прав.
     *
     * @throws BusinessRuleException
     */
    public function block(User $user, User $admin, string $reason): void
    {
        DB::transaction(function () use ($user, $admin, $reason) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->role === UserRole::Admin) {
                throw new BusinessRuleException(__('messages.cannot_block_admin'));
            }
            if ($user->is_blocked) {
                return;
            }

            $this->membership->removeBlockedUser($user, $admin);

            $user->forceFill([
                'is_blocked' => true,
                'blocked_reason' => $reason,
                'blocked_at' => now(),
            ])->save();

            // активные сессии завершаются, «запомнить меня» перестаёт работать
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->setRememberToken(null);
            $user->saveQuietly();

            $this->audit->log('user.blocked', $user, ['is_blocked' => false], ['is_blocked' => true, 'reason' => $reason], $admin);
        });
    }

    /** Снимает блокировку и уведомляет пользователя. */
    public function unblock(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $user->is_blocked) {
                return;
            }
            $old = ['is_blocked' => true, 'reason' => $user->blocked_reason];
            $user->forceFill(['is_blocked' => false, 'blocked_reason' => null, 'blocked_at' => null])->save();

            $this->notifier->send($user, 'user.unblocked', 'Ваша учётная запись разблокирована. Вы снова можете входить на сайт.');
            $this->audit->log('user.unblocked', $user, $old, ['is_blocked' => false], $admin);
        });
    }
}
