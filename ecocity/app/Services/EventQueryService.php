<?php

namespace App\Services;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Contracts\Pagination\LengthAwarePaginator; // LengthAwarePaginator — постраничный вывод с общим числом записей
use Illuminate\Database\Eloquent\Builder; // Builder — построитель запросов Eloquent
use Illuminate\Support\Collection; // Collection — коллекция (удобный массив с методами map, filter и т. д.)

/**
 * Выборки мероприятий для публичных страниц: фильтры, сортировка, карточки.
 * Число запросов не зависит от количества записей (подзапрос занятых мест).
 */
class EventQueryService
{
    public const PER_PAGE = 9;

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, ?User $viewer): LengthAwarePaginator
    {
        $query = Event::query()->withSeats()->with('direction');

        if (! $viewer?->isAdmin()) {
            $query->published();
        }

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'date');

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['direction'])) {
            $query->where('events.direction_id', (int) $filters['direction']);
        }

        if (! empty($filters['status'])) {
            $query->where('events.status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->where('events.starts_at', '>=', Fmt::parseLocal($filters['from'].' 00:00'));
        }

        if (! empty($filters['to'])) {
            $query->where('events.starts_at', '<', Fmt::parseLocal($filters['to'].' 00:00')->addDay());
        }

        if (! empty($filters['q'])) {
            $term = '%'.addcslashes((string) $filters['q'], '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('events.title', 'like', $term)->orWhere('events.address', 'like', $term));
        }

        if (! empty($filters['free'])) {
            // столбец seats.occupied добавляет scopeWithSeats()
            $query->whereRaw('events.max_participants > COALESCE(seats.occupied, 0)');
        }
    }

    /** Применяет выбранную сортировку к запросу. */
    private function applySort(Builder $query, string $sort): void
    {
        if ($sort === 'free') {
            $query->orderByRaw('GREATEST(0, events.max_participants - occupied_seats) DESC')->orderBy('events.starts_at');

            return;
        }

        // по умолчанию: ближайшие предстоящие сначала, затем прошедшие в обратном порядке
        $now = now()->format('Y-m-d H:i:s');
        $query->orderByRaw('(events.starts_at >= ?) DESC', [$now])
            ->orderByRaw('CASE WHEN events.starts_at >= ? THEN events.starts_at END ASC', [$now])
            ->orderByDesc('events.starts_at')
            ->orderBy('events.id');
    }

    /**
     * Карточки главной: сначала «Регистрация открыта» по дате, затем «закрыта» в будущем.
     */
    public function upcomingForHome(int $limit = 3): Collection
    {
        $open = Event::query()->withSeats()->with('direction')
            ->where('status', EventStatus::Open->value)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();

        if ($open->count() >= $limit) {
            return $open;
        }

        $closed = Event::query()->withSeats()->with('direction')
            ->where('status', EventStatus::Closed->value)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->limit($limit - $open->count())
            ->get();

        return $open->concat($closed);
    }

    /**
     * Статусы регистраций команды пользователя на мероприятия страницы (один запрос).
     *
     * @param  iterable<Event>  $events
     * @return Collection<int, Registration>
     */
    public function teamRegistrations(iterable $events, ?User $viewer): Collection
    {
        $teamId = $viewer?->membership?->team_id;
        if ($teamId === null) {
            return collect();
        }

        $ids = collect($events)->pluck('id');

        return Registration::where('team_id', $teamId)
            ->whereIn('event_id', $ids)
            ->orderByDesc('id')
            ->get()
            ->unique('event_id')
            ->keyBy('event_id');
    }
}
