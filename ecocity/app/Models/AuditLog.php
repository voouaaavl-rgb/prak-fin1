<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)
use LogicException; // LogicException — исключение для ошибок логики программы

/**
 * Запись журнала аудита. Только создание: изменение и удаление запрещены.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
    ];

    /** Названия действий для журнала */
    public const ACTIONS = [
        'auth.login' => 'Вход',
        'auth.login_failed' => 'Неудачная попытка входа',
        'auth.login_blocked' => 'Вход заблокированного пользователя',
        'auth.logout' => 'Выход',
        'user.registered' => 'Регистрация пользователя',
        'user.profile_updated' => 'Изменение профиля',
        'user.password_changed' => 'Смена пароля',
        'user.blocked' => 'Блокировка пользователя',
        'user.unblocked' => 'Разблокировка пользователя',
        'volunteer_application.created' => 'Заявка волонтёра подана',
        'volunteer_application.approved' => 'Заявка волонтёра одобрена',
        'volunteer_application.rejected' => 'Заявка волонтёра отклонена',
        'team.created' => 'Создание команды',
        'team.updated' => 'Изменение команды',
        'team.member_joined' => 'Вступление в команду',
        'team.member_left' => 'Выход из команды',
        'team.member_kicked' => 'Исключение из команды',
        'team.member_blocked' => 'Исключение из команды (блокировка)',
        'team.captain_transferred' => 'Передача капитанства',
        'team.disbanded' => 'Расформирование команды',
        'join_request.created' => 'Заявка на вступление',
        'join_request.withdrawn' => 'Заявка на вступление отозвана',
        'join_request.rejected' => 'Заявка на вступление отклонена',
        'invite.created' => 'Создание приглашения',
        'invite.revoked' => 'Отзыв приглашения',
        'event.created' => 'Создание мероприятия',
        'event.updated' => 'Изменение мероприятия',
        'event.deleted' => 'Удаление мероприятия',
        'event.status_changed' => 'Смена статуса мероприятия',
        'event.attendance_marked' => 'Отметка присутствия',
        'registration.created' => 'Регистрация команды',
        'registration.waitlisted' => 'Постановка в лист ожидания',
        'registration.confirmed_from_waitlist' => 'Подтверждение из листа ожидания',
        'registration.cancelled' => 'Отмена регистрации',
        'registration.excluded' => 'Исключение команды из мероприятия',
    ];

    /** Названия типов объектов */
    public const TYPES = [
        'user' => 'Пользователь',
        'team' => 'Команда',
        'joinrequest' => 'Заявка на вступление',
        'invite' => 'Приглашение',
        'event' => 'Мероприятие',
        'registration' => 'Регистрация',
        'volunteerapplication' => 'Заявка волонтёра',
    ];

    /** Русское название действия для журнала. */
    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    /** Русское название типа объекта. */
    public function typeLabel(): string
    {
        return self::TYPES[$this->subject_type] ?? (string) $this->subject_type;
    }

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** Запрещает изменять и удалять записи журнала — журнал неизменяем. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Записи журнала аудита нельзя изменять.'));
        static::deleting(fn () => throw new LogicException('Записи журнала аудита нельзя удалять.'));
    }

    /** Пользователь, выполнивший действие (null — система). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
