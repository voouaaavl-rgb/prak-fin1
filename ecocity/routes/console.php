<?php

use Illuminate\Support\Facades\Schedule; // Schedule — планировщик задач

// Автоматическое закрытие регистрации (php artisan schedule:work или cron с schedule:run)
Schedule::command('events:close-registrations')->everyMinute()->withoutOverlapping();
