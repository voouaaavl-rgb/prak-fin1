<?php

namespace App\Http\Controllers;

use App\Exceptions\StaleModelException; // StaleModelException — оптимистическая блокировка: запись изменена после открытия формы
use App\Http\Requests\Events\EventRequest; // EventRequest — создание и редактирование мероприятия
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\EventService; // EventService — создание, редактирование и удаление мероприятий
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Создание, редактирование и удаление мероприятий (только администратор). */
class EventAdminController extends Controller
{
    /** Форма создания мероприятия. */
    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => $this->directions()]);
    }

    /** Создаёт мероприятие в статусе «Черновик». */
    public function store(EventRequest $request, EventService $service): RedirectResponse
    {
        $event = $service->create($request->eventData(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Мероприятие создано в статусе «Черновик».');
    }

    /** Форма редактирования мероприятия. */
    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => $this->directions()]);
    }

    /** Сохраняет изменения с проверкой версии (оптимистическая блокировка). */
    public function update(EventRequest $request, Event $event, EventService $service): RedirectResponse
    {
        try {
            $service->update(
                $event,
                $request->eventData(),
                (int) $request->validated('version'),
                $request->file('image'),
                $request->boolean('remove_image'),
                $request->user(),
            );
        } catch (StaleModelException) {
            // форма показывается повторно с введёнными значениями
            return back()->withInput($request->except('image'))->with('error', __('messages.optimistic_lock'));
        }

        return redirect()->route('events.show', $event)->with('success', 'Изменения сохранены.');
    }

    /** Удаляет мероприятие (разрешено только для черновика). */
    public function destroy(Request $request, Event $event, EventService $service): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $service->delete($event, $request->user());

        return redirect()->route('events.index')->with('success', 'Мероприятие «'.$event->title.'» удалено.');
    }

    /** Список направлений для выпадающего списка в форме. */
    private function directions()
    {
        return Direction::orderBy('sort')->pluck('name', 'id');
    }
}
