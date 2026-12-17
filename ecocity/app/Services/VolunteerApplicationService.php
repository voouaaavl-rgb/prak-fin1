<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\ApplicationRejectedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class VolunteerApplicationService
{
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    public static function rateLimitKey(string $ip): string
    {
        return 'volunteer-form:'.$ip;
    }

    /** @param array<string, mixed> $data */
    public function submit(array $data, string $ip): VolunteerApplication
    {
        $application = DB::transaction(function () use ($data) {
            $application = VolunteerApplication::create($data);

            $this->audit->log('volunteer_application.created', $application, [], [
                'full_name' => $application->full_name,
                'email' => $application->email,
                'participation' => $application->participation,
            ]);

            $this->notifier->admins(
                'volunteer_application.created',
                'Новая заявка волонтёра №'.$application->id.' от '.$application->full_name.'.',
                Route::has('applications.show') ? route('applications.show', $application, absolute: false) : null,
            );

            return $application;
        });

        $this->hitRateLimit($ip);

        return $application;
    }

    /** Ловушка сработала: делаем вид, что заявка принята, ничего не сохраняем */
    public function fakeSubmit(string $ip): int
    {
        $this->hitRateLimit($ip);

        return random_int(100, 9999);
    }

    /**
     * Одобрение заявки — одна транзакция: пользователь с временным паролем,
     * письмо с паролем, автоматическая заявка в команду (если найдена).
     *
     * @return array{user: User, team: ?Team, teamRequested: bool}
     *
     * @throws BusinessRuleException
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        return DB::transaction(function () use ($application, $admin) {
            // блокировка строки: одновременное рассмотрение двумя администраторами
            $application = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($application);

            if (User::where('email', $application->email)->exists()) {
                throw new BusinessRuleException(__('messages.email_taken'));
            }
            if (User::where('phone', $application->phone)->exists()) {
                throw new BusinessRuleException(__('messages.phone_taken'));
            }

            $temporaryPassword = $this->temporaryPassword();

            $user = new User([
                'name' => $application->full_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'password' => $temporaryPassword,
            ]);
            $user->must_change_password = true;
            $user->save();

            $application->status = VolunteerApplicationStatus::Approved;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->user_id = $user->id;
            $application->save();

            $team = null;
            $requested = false;
            if ($application->participation === ParticipationFormat::Team && $application->team_name) {
                $team = Team::active()->where('active_name_key', Team::nameKey($application->team_name))->first();
                if ($team !== null) {
                    $this->createJoinRequest($team, $user);
                    $requested = true;
                }
            }

            $this->audit->log('volunteer_application.approved', $application,
                ['status' => VolunteerApplicationStatus::Pending->value],
                ['status' => VolunteerApplicationStatus::Approved->value, 'user_id' => $user->id, 'team_request' => $team?->id],
                $admin);

            // пароль уходит только в письмо (после фиксации транзакции)
            DB::afterCommit(fn () => Mail::to($user->email)->send(new TemporaryPasswordMail($user, $temporaryPassword)));

            return ['user' => $user, 'team' => $team, 'teamRequested' => $requested];
        });
    }

    /** @throws BusinessRuleException */
    public function reject(VolunteerApplication $application, User $admin, string $reason): VolunteerApplication
    {
        return DB::transaction(function () use ($application, $admin, $reason) {
            $application = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($application);

            $application->status = VolunteerApplicationStatus::Rejected;
            $application->reject_reason = $reason;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->save();

            $this->audit->log('volunteer_application.rejected', $application,
                ['status' => VolunteerApplicationStatus::Pending->value],
                ['status' => VolunteerApplicationStatus::Rejected->value, 'reason' => $reason],
                $admin);

            DB::afterCommit(fn () => Mail::to($application->email)->send(new ApplicationRejectedMail($application)));

            return $application;
        });
    }

    private function ensurePending(VolunteerApplication $application): void
    {
        if (! $application->status->canTransitionTo(VolunteerApplicationStatus::Approved)) {
            throw new BusinessRuleException(__('messages.application_already_reviewed', ['id' => $application->id]));
        }
    }

    /** Заявка нового пользователя в найденную команду + уведомление капитану */
    private function createJoinRequest(Team $team, User $user): void
    {
        $request = new JoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
        $request->status = JoinRequestStatus::Pending;
        $request->save();

        $captain = $team->captainMembership?->user;
        $this->notifier->send($captain, 'join_request.created',
            'Новая заявка на вступление в команду «'.$team->name.'» от пользователя '.$user->name.'.',
            Route::has('teams.show') ? route('teams.show', $team, absolute: false) : null);
    }

    /** Случайный временный пароль из 12 символов (буквы и цифры) */
    private function temporaryPassword(): string
    {
        do {
            $password = Str::password(12, letters: true, numbers: true, symbols: false, spaces: false);
        } while (! preg_match('/\p{L}/u', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    private function hitRateLimit(string $ip): void
    {
        RateLimiter::hit(self::rateLimitKey($ip), 3600);
    }
}
