<?php

namespace App\Http\Controllers;

use App\Http\Requests\Events\ChangeStatusRequest; // ChangeStatusRequest — проверка формы смены статуса мероприятия
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\EventStatusService; // EventStatusService — жизненный цикл мероприятия
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу

/** Смена статуса мероприятия администратором. */
class EventStatusController extends Controller
{
    /** Переводит мероприятие в новый статус с проверкой условий перехода. */
    public function update(ChangeStatusRequest $request, Event $event, EventStatusService $service): RedirectResponse
    {
        $event = $service->transition($event, $request->status(), $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)
            ->with('success', 'Статус изменён на «'.$event->status->label().'».');
    }
}
