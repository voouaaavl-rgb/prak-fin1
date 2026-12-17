<?php

namespace App\Services;

use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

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

    private function hitRateLimit(string $ip): void
    {
        RateLimiter::hit(self::rateLimitKey($ip), 3600);
    }
}
