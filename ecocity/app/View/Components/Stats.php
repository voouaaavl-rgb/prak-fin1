<?php

namespace App\View\Components;

use App\Services\StatsService; // StatsService — блок «EcoCity в цифрах»: один сервис для главной и «О компании»
use Illuminate\View\Component; // Component — базовый класс Blade-компонента
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/**
 * Blade-компонент «EcoCity в цифрах» (главная и «О компании»).
 */
class Stats extends Component
{
    /** @var array{users: int, teams: int, events: int, volunteers: int} */
    public array $stats;

    /** Получает статистику для блока на главной странице. */
    public function __construct(StatsService $service, public string $heading = 'EcoCity в цифрах')
    {
        $this->stats = $service->get();
    }

    /** Шаблон компонента. */
    public function render(): View
    {
        return view('components.stats');
    }
}
