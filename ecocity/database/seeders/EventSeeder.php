<?php

namespace Database\Seeders;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\EventStatusHistory; // EventStatusHistory — модель записи истории статусов мероприятия, таблица event_status_histories
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\RegistrationMember; // RegistrationMember — модель снимка состава регистрации (кто из команды идёт на мероприятие) и отметки присутствия
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\User; // User — модель пользователя, таблица users
use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время
use Database\Seeders\Concerns\RelativeDates; // RelativeDates — даты демонстрационных данных относительно момента запуска сидера (D)
use Illuminate\Database\Seeder; // Seeder — базовый класс для заполнения базы данными

/** Демонстрационные мероприятия во всех статусах и регистрации на них. */
class EventSeeder extends Seeder
{
    use RelativeDates; // трейты: RelativeDates — относительные даты

    private User $admin;

    /** Создаёт мероприятия, историю статусов, регистрации и отметки присутствия. */
    public function run(): void
    {
        $this->admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $dir = fn (string $slug) => Direction::where('slug', $slug)->value('id');
        $team = fn (string $name) => Team::where('name', $name)->firstOrFail();

        // 1. Субботник в Центральном парке — регистрация открыта
        $e1 = $this->event(1, $dir('parks'), 'Субботник в Центральном парке',
            "Весенняя уборка аллей и газонов Центрального парка после зимы.\nСобираем мусор, прошлогоднюю листву и сухие ветки, приводим в порядок зоны отдыха. Перчатки, мешки и инвентарь выдаём на месте, перед началом проводим инструктаж по технике безопасности.",
            'г. Астана, Центральный парк, главный вход со стороны ул. Бейбитшилик',
            $this->at(7, '10:00'), $this->at(7, '14:00'), 20, $this->at(-5, '09:00'), $this->at(5, '18:00'), EventStatus::Open);
        $this->confirmed($e1, $team('Зелёный патруль'));
        $this->confirmed($e1, $team('Чистый берег'));

        // 2. Очистка берега реки Есиль — регистрация открыта
        $e2 = $this->event(2, $dir('rivers'), 'Очистка берега реки Есиль',
            "Очищаем береговую линию Есиля от пластика и бытовых отходов, которые попадают в воду.\nСобранный пластик сортируем на месте и отправляем на переработку. Возьмите удобную обувь и одежду по погоде.",
            'г. Астана, набережная реки Есиль, у моста Атырау',
            $this->at(7, '13:00'), $this->at(7, '17:00'), 15, $this->at(-5, '09:00'), $this->at(6, '18:00'), EventStatus::Open);
        $this->confirmed($e2, $team('Эко-десант'));

        // 3. Чистые улицы Старого города — регистрация открыта, есть лист ожидания
        $e3 = $this->event(3, $dir('streets'), 'Чистые улицы Старого города',
            "Убираем тротуары, газоны и остановки общественного транспорта в Старом городе.\nРаботаем небольшими группами по кварталам, в конце акции — общая фотография и чай для участников.",
            'г. Астана, ул. Кенесары, от пересечения с пр. Абая',
            $this->at(12, '09:00'), $this->at(12, '12:00'), 10, $this->at(-3, '09:00'), $this->at(10, '18:00'), EventStatus::Open);
        $this->confirmed($e3, $team('Эко-десант'));
        $this->waitlisted($e3, $team('Зелёный патруль'));

        // 4. Высадка деревьев в сквере Победы — регистрация закрыта
        $e4 = $this->event(4, $dir('greening'), 'Высадка деревьев в сквере Победы',
            "Высаживаем молодые деревья и кустарники, разбиваем цветники в сквере Победы.\nEcoCity обеспечивает саженцы, лопаты и лейки. Каждый участник получит именную табличку у своего дерева.",
            'г. Астана, сквер Победы',
            $this->at(2, '10:00'), $this->at(2, '15:00'), 30, $this->at(-10, '09:00'), $this->at(-1, '18:00'), EventStatus::Closed);
        $this->confirmed($e4, $team('Листопад'));
        $this->confirmed($e4, $team('Городские садовники'));
        $this->history($e4, [
            [null, EventStatus::Draft, $this->at(-12, '12:00')],
            [EventStatus::Draft, EventStatus::Open, $this->at(-10, '09:00')],
            [EventStatus::Open, EventStatus::Closed, $this->at(-1, '18:00')],
        ]);

        // 5. Весенняя уборка набережной — завершено
        $e5 = $this->event(5, $dir('rivers'), 'Весенняя уборка набережной',
            "Уборка набережной и прибрежной зелёной зоны.\nСобрали более 60 мешков мусора, отдельно отсортировали пластик и стекло для переработки.",
            'г. Астана, набережная Есиля, Водно-зелёный бульвар',
            $this->at(-20, '10:00'), $this->at(-20, '13:00'), 25, $this->at(-35, '09:00'), $this->at(-22, '18:00'), EventStatus::Completed);
        // снимок «Зелёного патруля»: user01–user04 (user05 вступил позже закрытия регистрации)
        $patrolSnapshot = User::whereIn('email', ['user01@ecocity.wsk', 'user02@ecocity.wsk', 'user03@ecocity.wsk', 'user04@ecocity.wsk'])->pluck('id')->all();
        $r5a = $this->confirmed($e5, $team('Зелёный патруль'), $patrolSnapshot);
        $r5b = $this->confirmed($e5, $team('Эко-десант'));
        $absent = User::whereIn('email', ['user19@ecocity.wsk', 'user20@ecocity.wsk'])->pluck('id')->all();
        foreach ([$r5a, $r5b] as $registration) {
            foreach ($registration->members as $member) {
                $member->attended = ! in_array($member->user_id, $absent, true);
                $member->attendance_marked_at = $this->at(-20, '15:00');
                $member->save();
            }
        }
        $this->history($e5, [
            [null, EventStatus::Draft, $this->at(-37, '12:00')],
            [EventStatus::Draft, EventStatus::Open, $this->at(-35, '09:00')],
            [EventStatus::Open, EventStatus::Closed, $this->at(-22, '18:00')],
            [EventStatus::Closed, EventStatus::Completed, $this->at(-20, '14:00')],
        ]);

        // 6. Эко-марафон — отменено
        $e6 = $this->event(6, $dir('streets'), 'Эко-марафон',
            "Большой городской марафон чистоты: команды соревнуются, кто соберёт больше мусора на своём участке.\nПобедители получат призы от партнёров EcoCity.",
            'г. Астана, пр. Мангилик Ел, площадь у ЭКСПО',
            $this->at(15, '08:00'), $this->at(15, '12:00'), 50, $this->at(-10, '09:00'), $this->at(10, '18:00'), EventStatus::Cancelled);
        $e6->cancel_reason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
        $e6->save();
        $r6 = $this->confirmed($e6, $team('Чистый берег'));
        $r6->status = RegistrationStatus::CancelledByEvent;
        $r6->ended_at = $this->hoursAgo(5);
        $r6->end_reason = $e6->cancel_reason;
        $r6->save();
        $this->history($e6, [
            [null, EventStatus::Draft, $this->at(-11, '12:00')],
            [EventStatus::Draft, EventStatus::Open, $this->at(-10, '09:00')],
            [EventStatus::Open, EventStatus::Cancelled, $this->hoursAgo(5), $e6->cancel_reason],
        ]);

        // 7. Озеленение школьного двора — черновик
        $this->event(7, $dir('greening'), 'Озеленение школьного двора',
            "Вместе с выпускниками школы №45 высаживаем аллею деревьев и разбиваем клумбы во дворе школы.\nУстанавливаем памятные таблички от выпуска этого года.",
            'г. Астана, ул. Сарайшык, 12, школа-лицей №45',
            $this->at(30, '10:00'), $this->at(30, '13:00'), 20, $this->at(5, '09:00'), $this->at(25, '18:00'), EventStatus::Draft);

        // 8. Уборка лесопарка — регистрация открыта, но период ещё не начался
        $this->event(8, $dir('parks'), 'Уборка лесопарка',
            "Наводим порядок в лесопарковой зоне: убираем мусор вдоль прогулочных троп и у мест отдыха.\nМаршрут проходит по живописным местам, возьмите воду и удобную обувь.",
            'г. Астана, лесопарк «Жасыл Ел», вход со стороны Кургальджинского шоссе',
            $this->at(25, '10:00'), $this->at(25, '14:00'), 40, $this->at(2, '09:00'), $this->at(20, '18:00'), EventStatus::Open);

        foreach ([$e1, $e2, $e3] as $event) {
            $this->history($event, [
                [null, EventStatus::Draft, $event->registration_starts_at->subDay()],
                [EventStatus::Draft, EventStatus::Open, $event->registration_starts_at],
            ]);
        }
        $e8 = Event::find(8);
        $this->history($e8, [
            [null, EventStatus::Draft, $this->hoursAgo(20)],
            [EventStatus::Draft, EventStatus::Open, $this->hoursAgo(19)],
        ]);
    }

    /** Создаёт одно мероприятие с историей статусов. */
    private function event(int $id, int $directionId, string $title, string $description, string $address,
        CarbonImmutable $start, CarbonImmutable $end, int $limit, CarbonImmutable $regStart, CarbonImmutable $regEnd,
        EventStatus $status): Event
    {
        $event = new Event([
            'direction_id' => $directionId,
            'title' => $title,
            'description' => $description,
            'starts_at' => $start,
            'ends_at' => $end,
            'address' => $address,
            'max_participants' => $limit,
            'registration_starts_at' => $regStart,
            'registration_ends_at' => $regEnd,
        ]);
        $event->id = $id;
        $event->status = $status;
        $event->created_by = $this->admin->id;
        $event->created_at = $regStart->subDays(2)->min($this->d());
        $event->save();

        return $event;
    }

    /** Подтверждённая регистрация со снимком состава (по умолчанию — текущий состав) */
    private function confirmed(Event $event, Team $team, ?array $userIds = null): Registration
    {
        $userIds ??= $team->members()->pluck('user_id')->all();

        $registration = new Registration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'team_size' => count($userIds),
            'created_by' => $team->captainMembership->user_id,
        ]);
        $registration->status = RegistrationStatus::Confirmed;
        $registration->confirmed_at = $event->registration_starts_at->addHours(2)->min($this->d());
        $registration->created_at = $registration->confirmed_at;
        $registration->save();

        foreach ($userIds as $userId) {
            RegistrationMember::create(['registration_id' => $registration->id, 'user_id' => $userId]);
        }

        return $registration->load('members');
    }

    /** Записывает команду в лист ожидания. */
    private function waitlisted(Event $event, Team $team): Registration
    {
        $registration = new Registration([
            'event_id' => $event->id,
            'team_id' => $team->id,
            'team_size' => $team->members()->count(),
            'created_by' => $team->captainMembership->user_id,
        ]);
        $registration->status = RegistrationStatus::Waitlisted;
        $registration->waitlisted_at = $this->hoursAgo(30);
        $registration->created_at = $registration->waitlisted_at;
        $registration->save();

        return $registration;
    }

    /** @param list<array{0: ?EventStatus, 1: EventStatus, 2: CarbonImmutable, 3?: string}> $chain */
    private function history(Event $event, array $chain): void
    {
        foreach ($chain as $step) {
            $row = new EventStatusHistory([
                'event_id' => $event->id,
                'user_id' => $this->admin->id,
                'from_status' => $step[0],
                'to_status' => $step[1],
                'comment' => $step[3] ?? ($step[0] === null ? 'Мероприятие создано' : null),
            ]);
            $row->created_at = $step[2];
            $row->save();
        }
    }
}
