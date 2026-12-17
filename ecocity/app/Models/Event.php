<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Event extends Model
{
    use HasFactory;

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

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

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

    public function freeSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    public function registrationNotStarted(): bool
    {
        return now()->lt($this->registration_starts_at);
    }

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

    public function hasEnded(): bool
    {
        return now()->gte($this->ends_at);
    }

    public function imageUrl(string $size = 'thumb'): string
    {
        if ($this->image) {
            return asset('storage/events/'.$this->image.'-'.$size.'.webp');
        }

        return $this->direction?->placeholderUrl() ?? asset('images/placeholders/park.webp');
    }

    public function excerpt(int $limit = 200): string
    {
        return Fmt::excerpt($this->description, $limit);
    }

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
