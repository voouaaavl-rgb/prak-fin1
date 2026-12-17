<?php

namespace App\Models;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Database\Eloquent\Builder; // Builder — построитель запросов Eloquent
use Illuminate\Database\Eloquent\Factories\HasFactory; // HasFactory — подключает фабрику тестовых данных к модели
use Illuminate\Database\Eloquent\Model; // Model — базовый класс моделей Eloquent (ORM)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // BelongsTo — связь «принадлежит» (внешний ключ в этой таблице)
use Illuminate\Database\Eloquent\Relations\HasMany; // HasMany — связь «один ко многим»
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных

/** Модель мероприятия, таблица events. */
class Event extends Model
{
    use HasFactory; // трейты: HasFactory — фабрика тестовых данных

    /**
     * status, cancel_reason, image, version меняются только сервисами.
     *
     * @var list<string>
     */
    protected $fillable = [
        'direction_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'address',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
    ];

    protected $attributes = [
        'status' => 'draft',
        'version' => 1,
    ];

    /** Приведение типов столбцов (даты, enum, JSON, булевы значения). */
    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'max_participants' => 'integer',
            'version' => 'integer',
        ];
    }

    /** Направление мероприятия. */
    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    /** Все регистрации команд на мероприятие. */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Только подтверждённые регистрации. */
    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

    /** История смены статусов. */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class);
    }

    /** @return list<string> статусы, видимые не только администратору */
    public static function publicStatuses(): array
    {
        return array_values(array_map(
            fn (EventStatus $s) => $s->value,
            array_filter(EventStatus::cases(), fn (EventStatus $s) => $s->isPublic()),
        ));
    }

    /** Мероприятия, видимые не администратору */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('events.status', '!=', EventStatus::Draft->value);
    }

    /**
     * Занятые места по всем мероприятиям одной агрегацией (GROUP BY event_id).
     */
    public static function occupiedAggregate(): \Illuminate\Database\Query\Builder
    {
        return DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->groupBy('registrations.event_id')
            ->select('registrations.event_id', DB::raw('COUNT(*) AS occupied'));
    }

    /**
     * Добавляет столбец occupied_seats (без N+1): производная таблица
     * считается один раз и присоединяется к списку, поэтому фильтр и
     * сортировка по свободным местам не пересчитывают её для каждой строки.
     */
    public function scopeWithSeats(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('events.*');
        }

        return $query
            ->leftJoinSub(self::occupiedAggregate(), 'seats', 'seats.event_id', '=', 'events.id')
            ->addSelect(DB::raw('COALESCE(seats.occupied, 0) AS occupied_seats'));
    }

    /** Сколько мест занято (сумма людей в снимках подтверждённых регистраций). */
    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) RegistrationMember::query()
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.event_id', $this->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->count();
    }

    /** Сколько мест свободно. */
    public function freeSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    /** Регистрация ещё не началась. */
    public function registrationNotStarted(): bool
    {
        return now()->lt($this->registration_starts_at);
    }

    /** Период регистрации уже закончился. */
    public function registrationPeriodOver(): bool
    {
        return now()->gte($this->registration_ends_at);
    }

    /** Регистрация реально открыта: статус + текущее время внутри периода */
    public function isRegistrationOpenNow(): bool
    {
        return $this->status === EventStatus::Open
            && ! $this->registrationNotStarted()
            && ! $this->registrationPeriodOver();
    }

    /** Мероприятие уже прошло. */
    public function hasEnded(): bool
    {
        return now()->gte($this->ends_at);
    }

    /** Адрес изображения нужного размера (или заглушки направления). */
    public function imageUrl(string $size = 'thumb'): string
    {
        if ($this->image) {
            return asset('storage/events/'.$this->image.'-'.$size.'.webp');
        }

        return $this->direction?->placeholderUrl() ?? asset('images/placeholders/park.webp');
    }

    /** Короткое описание для карточки в списке. */
    public function excerpt(int $limit = 200): string
    {
        return Fmt::excerpt($this->description, $limit);
    }

    /** Текст meta description для поисковых систем. */
    public function metaDescription(): string
    {
        return Fmt::excerpt($this->description, 160);
    }

    /** Пересекается ли по времени с другим мероприятием */
    public function overlaps(Event $other): bool
    {
        return $this->starts_at->lt($other->ends_at) && $this->ends_at->gt($other->starts_at);
    }
}
