<?php

namespace App\Console\Commands;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Exceptions\BusinessRuleException; // BusinessRuleException — операция запрещена бизнес-правилами
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\EventStatusService; // EventStatusService — жизненный цикл мероприятия
use Illuminate\Console\Command; // Command — базовый класс консольной команды artisan

/**
 * Автоматическое закрытие регистрации по окончании периода.
 * Идемпотентна: повторный запуск ничего не меняет.
 */
class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрыть регистрацию на мероприятия, у которых истёк период регистрации';

    /**
     * Точка входа команды: закрывает регистрацию у всех мероприятий, у которых истёк период,
     * и выводит число обработанных мероприятий. Повторный запуск ничего не меняет.
     */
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
