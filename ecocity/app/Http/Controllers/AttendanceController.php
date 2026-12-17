<?php

namespace App\Http\Controllers;

use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\AttendanceService; // AttendanceService — отметка присутствия участников завершённого мероприятия
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)

/** Контроллер отметок присутствия участников на завершённом мероприятии. */
class AttendanceController extends Controller
{
    /** Сохраняет отметки присутствия одной формой (только администратор и только в разрешённый срок). */
    public function update(Request $request, Event $event, AttendanceService $service): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ]);

        $service->save($event, $data['attended'] ?? [], $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Отметки присутствия сохранены.');
    }
}
