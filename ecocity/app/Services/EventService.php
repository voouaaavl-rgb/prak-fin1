<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Exceptions\StaleModelException; // StaleModelException — оптимистическая блокировка: запись изменена после открытия формы
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\EventStatusHistory; // EventStatusHistory — модель записи истории статусов мероприятия, таблица event_status_histories
use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Http\UploadedFile; // UploadedFile — загруженный файл
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/**
 * Создание, редактирование и удаление мероприятий.
 */
class EventService
{
    /** Зависимости внедряются контейнером Laravel автоматически. */
    public function __construct(
        private EventImageService $images,
        private WaitlistService $waitlist,
        private Notifier $notifier,
        private AuditLogger $audit,
        private StatsService $stats,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, ?UploadedFile $image, User $admin): Event
    {
        $imageBase = $image ? $this->images->store($image) : null;

        try {
            return DB::transaction(function () use ($data, $imageBase, $admin) {
                $event = new Event($data);
                $event->status = EventStatus::Draft;
                $event->image = $imageBase;
                $event->created_by = $admin->id;
                $event->save();

                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'user_id' => $admin->id,
                    'from_status' => null,
                    'to_status' => EventStatus::Draft->value,
                    'comment' => 'Мероприятие создано',
                ]);

                $this->audit->log('event.created', $event, [], $this->auditValues($event), $admin);

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->delete($imageBase);
            throw $e;
        }
    }

    /**
     * Сохранение с оптимистической блокировкой: version из формы должна
     * совпадать с текущей, иначе изменения не записываются.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws StaleModelException
     */
    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage, User $admin): Event
    {
        $newImage = $image ? $this->images->store($image) : null;
        $oldImage = null;

        try {
            $event = DB::transaction(function () use ($event, $data, $version, $newImage, $removeImage, $admin, &$oldImage) {
                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
                if ($event->version !== $version) {
                    throw new StaleModelException;
                }

                $oldMax = $event->max_participants;
                $event->fill($data);

                if ($newImage !== null || $removeImage) {
                    $oldImage = $event->image;
                    $event->image = $newImage;
                }

                [$old, $new] = $this->audit->diff($event);
                if ($new === []) {
                    return $event;
                }

                $event->version = $event->version + 1;
                $event->save();
                $this->audit->log('event.updated', $event, $old, $new, $admin);

                $this->notifyScheduleChange($event, $old);

                // увеличение лимита при открытой регистрации — обработка листа ожидания
                if ($event->status === EventStatus::Open && $event->max_participants > $oldMax) {
                    $this->waitlist->process($event);
                }

                return $event;
            });
        } catch (\Throwable $e) {
            $this->images->delete($newImage);
            throw $e;
        }

        // старые файлы удаляются только после успешной фиксации
        if ($oldImage !== null && $oldImage !== $event->image) {
            $this->images->delete($oldImage);
        }
        $this->stats->flush();

        return $event;
    }

    /** Удаление разрешено только для черновика */
    public function delete(Event $event, User $admin): void
    {
        DB::transaction(function () use ($event, $admin) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status !== EventStatus::Draft || $event->registrations()->exists()) {
                throw new BusinessRuleException('Удалить можно только мероприятие в статусе «Черновик».');
            }
            $this->audit->log('event.deleted', $event, $this->auditValues($event), [], $admin);
            $image = $event->image;
            $event->statusHistory()->delete();
            $event->delete();
            DB::afterCommit(fn () => $this->images->delete($image));
        });
    }

    /** Изменены дата, время или адрес — уведомить участников подтверждённых регистраций */
    private function notifyScheduleChange(Event $event, array $old): void
    {
        $changed = array_intersect(array_keys($old), ['starts_at', 'ends_at', 'address']);
        if ($changed === []) {
            return;
        }

        $users = User::query()
            ->join('registration_members', 'registration_members.user_id', '=', 'users.id')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.event_id', $event->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->select('users.*')
            ->distinct()
            ->get();

        $this->notifier->send($users, 'event.schedule_changed',
            'Изменены дата, время или место проведения мероприятия «'.$event->title.'»: '
            .\App\Support\Fmt::dt($event->starts_at).', '.$event->address.'.',
            route('events.show', $event, absolute: false));
    }

    /** Поля мероприятия, которые записываются в журнал аудита. */
    private function auditValues(Event $event): array
    {
        return $event->only(['title', 'direction_id', 'starts_at', 'ends_at', 'address', 'max_participants', 'registration_starts_at', 'registration_ends_at', 'status', 'image']);
    }
}
