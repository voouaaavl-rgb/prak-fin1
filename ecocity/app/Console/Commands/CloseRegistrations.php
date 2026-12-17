<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Console\Command;

/**
 * Автоматическое закрытие регистрации по окончании периода.
 * Идемпотентна: повторный запуск ничего не меняет.
 */
class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрыть регистрацию на мероприятия, у которых истёк период регистрации';

    public function handle(EventStatusService $statuses): int
    {
        $processed = 0;

        Event::query()
            ->where('status', EventStatus::Open->value)
            ->where('registration_ends_at', '<=', now())
            ->orderBy('id')
            ->each(function (Event $event) use ($statuses, &$processed) {
                try {
                    $statuses->transition($event, EventStatus::Closed, null, 'Автоматически: истёк период регистрации');
                    $processed++;
                } catch (BusinessRuleException) {
                    // статус уже изменён параллельно — пропускаем
                }
            });

        $this->info("Обработано мероприятий: {$processed}");

        return self::SUCCESS;
    }
}
