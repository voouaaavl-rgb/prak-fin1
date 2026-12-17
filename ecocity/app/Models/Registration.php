<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Registration extends Model
{
    protected $fillable = ['event_id', 'team_id', 'team_size', 'created_by'];

    /**
     * Микросекунды сохраняются для waitlisted_at (DATETIME(6)) — порядок FIFO
     * листа ожидания; остальные столбцы MySQL округляет до секунд.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'team_size' => 'integer',
            'waitlisted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Состав (снимок) регистрации */
    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }
}
