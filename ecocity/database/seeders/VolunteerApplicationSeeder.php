<?php

namespace Database\Seeders;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\Concerns\RelativeDates;
use Illuminate\Database\Seeder;

class VolunteerApplicationSeeder extends Seeder
{
    use RelativeDates;

    public function run(): void
    {
        $dir = fn (string $slug) => Direction::where('slug', $slug)->value('id');
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $user29 = User::where('email', 'user29@ecocity.wsk')->firstOrFail();

        // 3 заявки «На рассмотрении»
        $this->make('Мария Иванова', 'maria.ivanova@example.com', '+77051112233', ParticipationFormat::Individual, null,
            $dir('parks'), ['weekend'], 'Хочу участвовать в уборках по выходным.', 3);
        $this->make('Ержан Сапаров', 'erzhan.saparov@example.com', '+77052223344', ParticipationFormat::Team, 'Листопад',
            $dir('greening'), ['weekday_evening', 'weekend'], 'Друзья уже в команде «Листопад».', 2);
        $this->make('Алина Цой', 'alina.tsoy@example.com', '+77053334455', ParticipationFormat::Team, 'Новые лица',
            $dir('streets'), ['weekday_morning'], null, 1);

        // 1 одобренная — из неё создан user29
        $approved = $this->make($user29->name, $user29->email, $user29->phone, ParticipationFormat::Individual, null,
            $dir('rivers'), ['weekend', 'weekday_evening'], 'Люблю работать у воды.', 20);
        $approved->status = VolunteerApplicationStatus::Approved;
        $approved->reviewed_by = $admin->id;
        $approved->reviewed_at = $this->daysAgo(19);
        $approved->user_id = $user29->id;
        $approved->save();

        // 1 отклонённая
        $rejected = $this->make('Пётр Сидоров', 'petr.sidorov@example.com', '+77054445566', ParticipationFormat::Individual, null,
            $dir('parks'), ['weekday_morning'], 'Готов помочь.', 10);
        $rejected->status = VolunteerApplicationStatus::Rejected;
        $rejected->reject_reason = 'Указанный телефон не отвечает, а письма возвращаются. Подайте заявку повторно с актуальными контактами.';
        $rejected->reviewed_by = $admin->id;
        $rejected->reviewed_at = $this->daysAgo(9);
        $rejected->save();
    }

    private function make(string $name, string $email, string $phone, ParticipationFormat $format, ?string $team,
        int $directionId, array $slots, ?string $comment, int $daysAgo): VolunteerApplication
    {
        $application = new VolunteerApplication([
            'full_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'participation' => $format,
            'team_name' => $team,
            'direction_id' => $directionId,
            'time_slots' => $slots,
            'comment' => $comment,
            'ip_address' => '127.0.0.1',
        ]);
        $application->created_at = $this->daysAgo($daysAgo);
        $application->save();

        return $application;
    }
}
