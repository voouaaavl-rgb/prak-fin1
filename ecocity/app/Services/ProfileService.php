<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\RegistrationMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\Phone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * «Мои мероприятия»: предстоящие (лично в составе подтверждённой регистрации)
     * и история участия на завершённых мероприятиях с отметкой присутствия.
     *
     * @return array{upcoming: Collection, history: Collection}
     */
    public function myEvents(User $user): array
    {
        $base = RegistrationMember::query()
            ->select('registration_members.*')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('registration_members.user_id', $user->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->with(['registration.event.direction', 'registration.team']);

        $upcoming = (clone $base)
            ->whereIn('events.status', [EventStatus::Open->value, EventStatus::Closed->value])
            ->where('events.ends_at', '>', now())
            ->orderBy('events.starts_at')
            ->get();

        $history = (clone $base)
            ->where('events.status', EventStatus::Completed->value)
            ->orderByDesc('events.starts_at')
            ->get();

        return ['upcoming' => $upcoming, 'history' => $history];
    }

    public function volunteerPreferences(User $user): ?VolunteerApplication
    {
        return VolunteerApplication::with('direction')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();
    }

    /** @param array{name: string, email: string, phone: string} $data */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => Phone::normalize($data['phone']),
            ]);
            [$old, $new] = $this->audit->diff($user);
            if ($new !== []) {
                $user->save();
                $this->audit->log('user.profile_updated', $user, $old, $new);
            }
        });
    }
}
