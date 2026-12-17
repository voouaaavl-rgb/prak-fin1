<?php

namespace App\View\Components;

use App\Services\StatsService;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Blade-компонент «EcoCity в цифрах» (главная и «О компании»).
 */
class Stats extends Component
{
    /** @var array{users: int, teams: int, events: int, volunteers: int} */
    public array $stats;

    public function __construct(StatsService $service, public string $heading = 'EcoCity в цифрах')
    {
        $this->stats = $service->get();
    }

    public function render(): View
    {
        return view('components.stats');
    }
}
